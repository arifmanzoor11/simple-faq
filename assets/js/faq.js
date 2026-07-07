document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".simple-faq-question").forEach(function (question) {
        question.addEventListener("click", function () {
            const item = this.parentNode;
            document.querySelectorAll(".simple-faq-item").forEach(function (faq) {
                if (faq !== item) {
                    faq.classList.remove("active");
                }
            });
            item.classList.toggle("active");
        });
    });
});