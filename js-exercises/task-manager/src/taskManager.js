/*
 * Punto de entrada. Los tests hacen require de este archivo.
 * `node src/taskManager.js` lanza el demo.
 */

const { Task } = require("./task/Task");
const { TaskManager } = require("./task/TaskManager");

module.exports = { Task, TaskManager };

if (require.main === module) {
    const manager = new TaskManager({ concurrency: 2 });
    manager.add(new Task("A", 500));
    manager.add(new Task("B", 500));
    manager.add(new Task("C", 500));

    manager.runAll().then((report) => {
        console.log(report);
    });
}
