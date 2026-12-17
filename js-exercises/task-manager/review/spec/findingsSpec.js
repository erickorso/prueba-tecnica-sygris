/*
 * Repros de la revisión. Describen el comportamiento que exigiría antes de
 * producción. Fallan con la entrega actual. La suite original no se ha tocado.
 */

const fs = require("fs");
const path = require("path");
const mod = require("../src/taskManager.js");
const Task = mod.Task;
const TaskManager = mod.TaskManager;

function createFakeClock() {
    let now = 0;
    let seq = 0;
    let timers = [];

    return {
        now: function () {
            return now;
        },
        setTimeout: function (fn, delay) {
            const id = ++seq;
            timers.push({ id: id, at: now + (delay || 0), fn: fn });
            return id;
        },
        clearTimeout: function (id) {
            timers = timers.filter(function (timer) {
                return timer.id !== id;
            });
        },
        advance: function (ms) {
            const target = now + ms;

            while (true) {
                const due = timers
                    .filter(function (timer) {
                        return timer.at <= target;
                    })
                    .sort(function (a, b) {
                        return a.at - b.at || a.id - b.id;
                    });

                if (due.length === 0) {
                    break;
                }

                const next = due[0];
                timers = timers.filter(function (timer) {
                    return timer.id !== next.id;
                });
                now = next.at;
                next.fn();
            }

            now = target;
        }
    };
}

function controllable(name) {
    let resolveFn;
    let rejectFn;
    const task = new Task(name, 0, function () {
        return new Promise(function (resolve, reject) {
            resolveFn = resolve;
            rejectFn = reject;
        });
    });

    task.resolve = function (value) {
        resolveFn(value);
    };
    task.reject = function (error) {
        rejectFn(error);
    };
    task.started = function () {
        return resolveFn !== undefined;
    };

    return task;
}

function flush() {
    return Promise.resolve().then(function () {
        return Promise.resolve();
    });
}

function withClock(options) {
    const clock = createFakeClock();

    return {
        clock: clock,
        manager: new TaskManager(Object.assign({
            setTimeoutFn: clock.setTimeout,
            clearTimeoutFn: clock.clearTimeout,
            nowFn: clock.now
        }, options))
    };
}

describe("review findings", function () {

    it("resolves the report when the budget expires even if a task is still running", function () {
        const env = withClock({ concurrency: 1, timeBudgetMs: 100 });
        const running = controllable("running");
        const waiting = controllable("waiting");
        env.manager.add(running);
        env.manager.add(waiting);

        let settled = false;
        env.manager.runAll().then(function () {
            settled = true;
        });

        return flush().then(function () {
            env.clock.advance(150);
            return flush();
        }).then(function () {
            expect(settled).toBe(true);
            expect(waiting.started()).toBe(false);
        });
    });

    it("records a synchronous throw as a failed task and still resolves the report", function () {
        const manager = new TaskManager({ concurrency: 1 });
        manager.add({
            name: "bad",
            run: function () {
                throw new Error("sync");
            }
        });

        return manager.runAll().then(function (report) {
            expect(report.tasks[0]).toEqual(jasmine.objectContaining({
                name: "bad",
                status: "failed",
                error: "sync"
            }));
            expect(report.status).toBe("completed-with-failures");
        });
    });

    it("does not drop the report when run() returns a plain value", function () {
        const manager = new TaskManager({ concurrency: 1 });
        manager.add({
            name: "plain",
            run: function () {
                return "ok";
            }
        });

        return manager.runAll().then(function (report) {
            expect(report.tasks[0].status).toBe("completed");
            expect(report.tasks[0].value).toBe("ok");
        });
    });

    it("keeps a task failure visible in the global status when the budget also expires", function () {
        const env = withClock({ concurrency: 2, timeBudgetMs: 100, onError: "continue" });
        const bad = controllable("bad");
        const slow = controllable("slow");
        env.manager.add(bad);
        env.manager.add(slow);

        const pending = env.manager.runAll();

        return flush().then(function () {
            bad.reject(new Error("boom"));
            return flush();
        }).then(function () {
            env.clock.advance(150);
            return pending;
        }).then(function (report) {
            const byName = {};
            report.tasks.forEach(function (task) {
                byName[task.name] = task;
            });

            expect(byName.bad.status).toBe("failed");
            expect(byName.slow.status).toBe("late");
            expect(report.counts.failed).toBe(1);
            expect(report.status).toBe("completed-with-failures");
            expect(report.timedOut).toBe(true);
        });
    });

    it("does not use async/await anywhere in the delivery", function () {
        const source = fs.readFileSync(path.join(__dirname, "../src/taskManager.js"), "utf8");

        expect(/\basync\b/.test(source)).toBe(false);
        expect(/\bawait\b/.test(source)).toBe(false);
    });

    it("runs the default Task on the injected clock", function () {
        const injected = [];
        const manager = new TaskManager({
            concurrency: 1,
            setTimeoutFn: function (fn, ms) {
                injected.push(ms);
                return 1;
            },
            clearTimeoutFn: function () {},
            nowFn: function () {
                return 0;
            }
        });

        spyOn(global, "setTimeout").and.callFake(function (fn, ms) {
            injected.push("global:" + ms);
            return 1;
        });

        manager.add(new Task("A", 25));
        manager.runAll();

        expect(injected).toContain(25);
        expect(injected).not.toContain("global:25");
    });

    it("requires an explicit concurrency instead of launching every task", function () {
        expect(function () {
            new TaskManager();
        }).toThrow();
    });
});
