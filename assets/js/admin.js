document.addEventListener("DOMContentLoaded", function () {
    const wrapper = document.getElementById("faq-wrapper");
    const addBtn = document.getElementById("add-faq");
    if (!wrapper || !addBtn) return;
    addBtn.addEventListener("click", function (e) {
        e.preventDefault();
        wrapper.insertAdjacentHTML(
            "beforeend",
            `
            <div class="faq-row">
                <label>Question</label>
                <input type="text" name="faq_question[]">
                <label>Answer</label>
                <textarea rows="5" name="faq_answer[]"></textarea>
                <button class="button remove-faq">
                    Remove
                </button>
            </div>
            `
        );
    });
    document.addEventListener("click", function (e) {
        if (e.target.classList.contains("remove-faq")) {
            e.preventDefault();
            e.target.closest(".faq-row").remove();
        }
    });
});