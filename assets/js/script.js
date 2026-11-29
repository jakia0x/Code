document.addEventListener("DOMContentLoaded", function () {
   
    var search = document.getElementById("searchInput");
    var category = document.getElementById("categoryFilter");
    function filterProducts() {
        var cards = document.querySelectorAll(".product-card");
        var word = search ? search.value.toLowerCase() : "";
        var selected = category ? category.value : "all";
        var visible = 0;
        cards.forEach(function (card) {
            var matchName = card.getAttribute("data-name").includes(word);
            var matchCategory = selected === "all" || card.getAttribute("data-category") === selected;
            card.style.display = matchName && matchCategory ? "" : "none";
            if (matchName && matchCategory) visible++;
        });
        var empty = document.getElementById("noResults");
        if (empty) empty.hidden = visible !== 0;
    }
    if (search) search.addEventListener("input", filterProducts);
    if (category) category.addEventListener("change", filterProducts);

    
    document.querySelectorAll(".add-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            var data = new FormData(); data.append("id", button.getAttribute("data-id"));
            var request = new XMLHttpRequest();
            request.open("POST", "api/api.php", true);
            request.onload = function () {
                if (request.status === 200) {
                    var result = JSON.parse(request.responseText);
                    var message = document.getElementById("cartMessage");
                    if (message) message.textContent = result.message;
                    if (result.success) document.querySelectorAll(".count").forEach(function (el) { el.textContent = result.count; });
                }
            };
            request.send(data);
        });
    });
});
