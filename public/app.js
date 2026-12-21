const root = document.documentElement;
const narrow = matchMedia("(max-width:1100px)");
function drawer(open = false) {
    root.classList.toggle("open", open);
    $("main,header").prop("inert", open);
    $("#sidebar").prop("inert", narrow.matches && !open);
    $("#toggle").attr(
        "aria-expanded",
        narrow.matches ? open : !root.classList.contains("mini"),
    );
    if (open) $(".brand").first().focus();
}
drawer();
narrow.addEventListener("change", () => drawer());
$("#toggle").click(() => {
    if (!narrow.matches) localStorage.mini = root.classList.toggle("mini");
    drawer(narrow.matches);
});
$("#shade,.menu a").click(() => drawer());
$(".group").click(function () {
    $(this)
        .attr("aria-expanded", this.ariaExpanded !== "true")
        .next()
        .stop(true, true)
        .slideToggle(220);
});
$("#theme").click(() => {
    localStorage.theme = root.classList.toggle("dark") ? "dark" : "light";
    $(document).trigger("theme");
});
function search() {
    $(".global").addClass("visible").find("[type=search]").focus();
}
$("#search-toggle").click(search);
$(document)
    .keydown((e) => {
        if (e.key === "Escape") {
            if (root.classList.contains("open")) {
                drawer();
                $("#toggle").focus();
            }
            $("details:not(.extra)").prop("open", false);
            $(".global").removeClass("visible");
        }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
            e.preventDefault();
            search();
        }
    })
    .click((e) => {
        $("details:not(.extra)")
            .not($(e.target).closest("details"))
            .prop("open", false);
        if (!$(e.target).closest(".global,#search-toggle").length)
            $(".global").removeClass("visible");
    });
lucide.createIcons();
$(".icon,summary,.quick").each(function () {
    this.ariaLabel = this.title;
});
$(".filter").on("input", function () {
    const q = this.value.toLowerCase();
    $(".item").each(function () {
        $(this).toggle(this.textContent.toLowerCase().includes(q));
    });
});
function alertBox(options) {
    return Swal.fire({
        background: "var(--surface)",
        color: "var(--heading)",
        confirmButtonColor: "var(--brand)",
        ...options,
    });
}
$("[data-toast]").each(function () {
    alertBox({
        toast: true,
        position: "top-end",
        icon: this.dataset.toast,
        titleText: this.textContent,
        timer: 4800,
        showConfirmButton: false,
    });
    if (this.dataset.toast === "success") $(this).hide();
});
$(document).on("submit", "form[method=post]", async function (event) {
    const button = event.originalEvent.submitter;
    if (this.classList.contains("busy")) return event.preventDefault();
    if (
        button &&
        !this.dataset.confirmed &&
        (["Selesai", "Revisi"].includes(button.value) ||
            this.getAttribute("action") === "/logout" ||
            this.id === "registration" ||
            this.id === "verify-reference" ||
            this.getAttribute("action") === "/users")
    ) {
        event.preventDefault();
        const answer = await alertBox({
            titleText: (button.title || button.textContent.trim()) + "?",
            showCancelButton: true,
            cancelButtonText: "Batal",
            confirmButtonText: "Ya, lanjutkan",
            focusCancel: true,
        });
        if (answer.isConfirmed) {
            this.dataset.confirmed = "yes";
            this.requestSubmit(button);
            delete this.dataset.confirmed;
        }
        return;
    }
    $(this).addClass("busy");
    $(button).addClass("loading");
    setTimeout(() => $(this).find("button").prop("disabled", true), 0);
});
window.addEventListener("pageshow", () =>
    $(".busy")
        .removeClass("busy")
        .find("button")
        .prop("disabled", false)
        .removeClass("loading"),
);
