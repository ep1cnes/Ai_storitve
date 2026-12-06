// Gumb s tremi črticami: odpre in zapre meni. Zapre se z Esc, klikom drugam ali izbiro povezave.
(function () {
    "use strict";
    var gumb = document.querySelector(".burger");
    var meni = document.getElementById("meni");
    if (!gumb || !meni) return;

    function nastavi(odprt) {
        meni.hidden = !odprt;
        gumb.setAttribute("aria-expanded", odprt ? "true" : "false");
        gumb.setAttribute("aria-label", odprt ? "Zapri meni" : "Odpri meni");
    }

    gumb.addEventListener("click", function () {
        var odprt = meni.hidden;
        nastavi(odprt);
        if (odprt) {
            var prvi = meni.querySelector("summary, a");
            if (prvi) prvi.focus();
        }
    });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && !meni.hidden) { nastavi(false); gumb.focus(); }
    });
    document.addEventListener("click", function (e) {
        if (!meni.hidden && !meni.contains(e.target) && !gumb.contains(e.target)) nastavi(false);
    });
    meni.addEventListener("click", function (e) {
        if (e.target.closest("a")) nastavi(false);
    });
})();
