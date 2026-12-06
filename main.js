document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("input[type=date]").forEach(input => {
        const today = new Date().toISOString().split("T")[0];
        input.min = today;
    });
});