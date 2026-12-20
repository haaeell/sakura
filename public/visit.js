const patientHeader = document.querySelector(".patient-head");
new ResizeObserver(() =>
    patientHeader.parentElement.style.setProperty(
        "--patient-height",
        patientHeader.offsetHeight + "px",
    ),
).observe(patientHeader);
const tabs = document.querySelectorAll("#division-tabs button");
function showDivision(id) {
    const target = document.getElementById(id);
    const active = target?.classList.contains("exam") ? id : "all";
    tabs.forEach((tab) =>
        tab.setAttribute("aria-pressed", String(tab.dataset.panel === active)),
    );
    document
        .querySelectorAll(".exam")
        .forEach(
            (panel) => (panel.hidden = active !== "all" && active !== panel.id),
        );
}
tabs.forEach((tab) =>
    tab.addEventListener("click", () => {
        showDivision(tab.dataset.panel);
        if (
            tab.parentElement.getBoundingClientRect().top <=
            patientHeader.getBoundingClientRect().bottom + 1
        ) {
            document
                .querySelector(".exam:not([hidden])")
                .scrollIntoView({ block: "start" });
        }
        history.replaceState(
            null,
            "",
            tab.dataset.panel === "all"
                ? location.pathname
                : "#" + tab.dataset.panel,
        );
    }),
);
showDivision(location.hash.slice(1));
window.addEventListener("hashchange", () =>
    showDivision(location.hash.slice(1)),
);
let updating = false;
if (document.querySelector("#visit").dataset.monitor === "1") {
    setInterval(() => {
        if (document.hidden || updating) return;
        updating = true;
        $.get(location.href, (html) => {
            const page = $("<div>").append($.parseHTML(html));
            if (!page.find("#visit").length) return location.reload();
            let changed = false;
            $(".exam").each(function () {
                const updated = page.find("#" + this.id);
                if (
                    updated.length &&
                    updated.attr("data-version") !== this.dataset.version
                ) {
                    updated.prop("hidden", this.hidden);
                    $(this).replaceWith(updated);
                    changed = true;
                }
            });
            if (!changed) return;
            for (const selector of ["#completion", "#provisional"]) {
                $(selector).html(page.find(selector).html());
            }
            tabs.forEach((tab) => {
                const selector =
                    '[data-panel="' + tab.dataset.panel + '"] .state';
                $(selector).replaceWith(page.find(selector));
            });
            lucide.createIcons();
        }).always(() => (updating = false));
    }, 15000);
}
