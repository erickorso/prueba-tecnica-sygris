class Task {
    constructor(name, delay) {
        this.name = name;
        this.delay = delay;
    }

    run() {
        const name = this.name;

        return new Promise((resolve) => {
            setTimeout(() => resolve(name), this.delay);
        });
    }
}

module.exports = { Task };
