function buildReport(tasks, results) {
    const reportTasks = results.map((result, index) => {
        const task = tasks[index];
        const name = task && task.name !== undefined && task.name !== null
            ? task.name
            : "task-" + index;

        if (result.status === "rejected") {
            const reason = result.reason;

            return {
                name: name,
                status: "failed",
                error: reason instanceof Error ? reason.message : String(reason)
            };
        }

        return { name: name, status: "completed" };
    });

    const failed = reportTasks.some((task) => task.status === "failed");

    return {
        status: failed ? "completed-with-failures" : "completed",
        tasks: reportTasks
    };
}

module.exports = { buildReport };
