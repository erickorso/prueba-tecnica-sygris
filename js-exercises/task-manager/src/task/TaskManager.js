const { buildReport } = require("../report/buildReport");

class TaskManager {
    /**
     * @param {{ concurrency: number }} options Entero >= 1. Sin tope propio.
     */
    constructor(options) {
        const concurrency = options && options.concurrency;

        if (typeof concurrency !== "number" || !Number.isInteger(concurrency) || concurrency < 1) {
            throw new Error("concurrency must be an integer >= 1");
        }

        this.concurrency = concurrency;
        this.queue = [];
    }

    add(task) {
        if (!task || typeof task.run !== "function") {
            throw new Error("add(task) requires a task with a run() method");
        }

        this.queue.push(task);
    }

    /**
     * Ejecuta la cola respetando `concurrency`.
     * Resuelve un informe aunque alguna tarea falle. No rechaza por eso.
     * Las tareas añadidas durante esta pasada no entran en ella.
     *
     * @returns {Promise<{ status: "completed" | "completed-with-failures", tasks: Array<{ name: string, status: "completed" | "failed", error?: string }> }>}
     */
    runAll() {
        const tasks = this.queue.slice();
        const results = new Array(tasks.length);
        let nextIndex = 0;
        let running = 0;

        return new Promise((resolve) => {
            const start = (index) => {
                let result;

                try {
                    result = tasks[index].run();
                } catch (reason) {
                    Promise.resolve().then(() => settle(index, "rejected", reason));
                    return;
                }

                Promise.resolve(result).then(
                    (value) => settle(index, "fulfilled", value),
                    (reason) => settle(index, "rejected", reason)
                );
            };

            const launch = () => {
                while (running < this.concurrency && nextIndex < tasks.length) {
                    const index = nextIndex;
                    nextIndex += 1;
                    running += 1;
                    start(index);
                }

                if (running === 0 && nextIndex >= tasks.length) {
                    resolve(buildReport(tasks, results));
                }
            };

            const settle = (index, status, payload) => {
                results[index] = status === "fulfilled"
                    ? { status: "fulfilled", value: payload }
                    : { status: "rejected", reason: payload };
                running -= 1;
                launch();
            };

            launch();
        });
    }
}

module.exports = { TaskManager };
