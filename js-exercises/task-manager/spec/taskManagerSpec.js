/*
 * Tests de la parte 1. No esperan el reloj real: las tareas las resuelve el test.
 */

const mod = require("../src/taskManager.js");
const Task = mod.Task;
const TaskManager = mod.TaskManager;

function controllable(name) {
    let resolveFn;
    let rejectFn;
    const task = {
        name: name,
        started: false,
        run() {
            task.started = true;

            return new Promise((resolve, reject) => {
                resolveFn = resolve;
                rejectFn = reject;
            });
        },
        resolve(value) {
            resolveFn(value);
        },
        reject(error) {
            rejectFn(error);
        }
    };

    return task;
}

function flush() {
    return Promise.resolve();
}

describe("TaskManager", function () {

    it("stores every added task in the queue", function () {
        const manager = new TaskManager({ concurrency: 2 });
        manager.add(new Task("A", 100));
        manager.add(new Task("B", 100));
        manager.add(new Task("C", 100));

        expect(manager.queue.length).toBe(3);
    });

    it("remembers the delay given to each task", function () {
        const task = new Task("A", 100);

        expect(task.delay).toBe(100);
    });

    it("rejects a task without run()", function () {
        const manager = new TaskManager({ concurrency: 1 });

        expect(function () { manager.add(null); }).toThrow();
        expect(function () { manager.add({}); }).toThrow();
        expect(function () { manager.add({ run: "no" }); }).toThrow();
        expect(manager.queue.length).toBe(0);
    });

    it("rejects a concurrency that is not an integer >= 1", function () {
        expect(function () { new TaskManager(); }).toThrow();
        expect(function () { new TaskManager({ concurrency: 0 }); }).toThrow();
        expect(function () { new TaskManager({ concurrency: 1.5 }); }).toThrow();
        expect(function () { new TaskManager({ concurrency: "2" }); }).toThrow();
    });

    it("uses task-0 when the task has no name", function () {
        const manager = new TaskManager({ concurrency: 1 });
        manager.add({
            run() {
                return Promise.resolve("x");
            }
        });

        return manager.runAll().then((report) => {
            expect(report.tasks).toEqual([{ name: "task-0", status: "completed" }]);
        });
    });

    it("resolves an empty queue as completed", function () {
        const manager = new TaskManager({ concurrency: 1 });

        return manager.runAll().then((report) => {
            expect(report).toEqual({ status: "completed", tasks: [] });
        });
    });

    it("does not start more tasks than concurrency", function () {
        const manager = new TaskManager({ concurrency: 2 });
        const tasks = [controllable("A"), controllable("B"), controllable("C")];
        tasks.forEach((task) => manager.add(task));

        const pending = manager.runAll();

        expect(tasks[0].started).toBe(true);
        expect(tasks[1].started).toBe(true);
        expect(tasks[2].started).toBe(false);

        tasks[0].resolve("a");

        return flush().then(() => {
            expect(tasks[2].started).toBe(true);
            tasks[1].resolve("b");
            tasks[2].resolve("c");

            return pending;
        }).then((report) => {
            expect(report.status).toBe("completed");
            expect(report.tasks).toEqual([
                { name: "A", status: "completed" },
                { name: "B", status: "completed" },
                { name: "C", status: "completed" }
            ]);
        });
    });

    it("waits for the previous task when concurrency is 1", function () {
        const manager = new TaskManager({ concurrency: 1 });
        const first = controllable("A");
        const second = controllable("B");
        manager.add(first);
        manager.add(second);

        const pending = manager.runAll();

        expect(first.started).toBe(true);
        expect(second.started).toBe(false);

        first.resolve("a");

        return flush().then(() => {
            expect(second.started).toBe(true);
            second.resolve("b");

            return pending;
        });
    });

    it("keeps successes and failures in add order", function () {
        const manager = new TaskManager({ concurrency: 2 });
        const ok = controllable("ok");
        const bad = controllable("bad");
        manager.add(ok);
        manager.add(bad);

        const pending = manager.runAll();
        bad.resolve("late");
        ok.reject(new Error("boom"));

        return pending.then((report) => {
            expect(report.status).toBe("completed-with-failures");
            expect(report.tasks).toEqual([
                { name: "ok", status: "failed", error: "boom" },
                { name: "bad", status: "completed" }
            ]);
        });
    });

    it("continues the queue after a failure", function () {
        const manager = new TaskManager({ concurrency: 1 });
        const bad = controllable("bad");
        const ok = controllable("ok");
        manager.add(bad);
        manager.add(ok);

        const pending = manager.runAll();

        expect(ok.started).toBe(false);
        bad.reject(new Error("boom"));

        return flush().then(() => {
            expect(ok.started).toBe(true);
            ok.resolve("a");

            return pending;
        }).then((report) => {
            expect(report.tasks.map((task) => task.status)).toEqual(["failed", "completed"]);
        });
    });

    it("counts a synchronous throw as failed", function () {
        const manager = new TaskManager({ concurrency: 1 });
        manager.add({
            name: "bad",
            run() {
                throw new Error("sync");
            }
        });

        return manager.runAll().then((report) => {
            expect(report).toEqual({
                status: "completed-with-failures",
                tasks: [{ name: "bad", status: "failed", error: "sync" }]
            });
        });
    });

    it("leaves out tasks added while a run is in progress", function () {
        const manager = new TaskManager({ concurrency: 1 });
        const first = controllable("A");
        manager.add(first);

        const pending = manager.runAll();
        manager.add(controllable("B"));
        first.resolve("a");

        return pending.then((report) => {
            expect(report.tasks).toEqual([{ name: "A", status: "completed" }]);
        });
    });
});
