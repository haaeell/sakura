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
$(document).on("click", "[data-toggle-password]", function () {
    const input = document.getElementById("password");
    if (!input) return;
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    this.setAttribute("aria-pressed", show ? "true" : "false");
    this.setAttribute(
        "aria-label",
        show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi",
    );
    this.innerHTML =
        '<i data-lucide="' +
        (show ? "eye-off" : "eye") +
        '" aria-hidden="true"></i>';
    lucide.createIcons();
});

const loginForm = document.getElementById("login-form");
if (loginForm) {
    const pw = document.getElementById("password");
    const caps = document.getElementById("caps-hint");
    const showCaps = (e) => {
        if (!caps) return;
        const on = e.getModifierState && e.getModifierState("CapsLock");
        caps.classList.toggle("show", !!on);
    };
    if (pw) {
        ["keyup", "keydown", "focus"].forEach((ev) =>
            pw.addEventListener(ev, showCaps),
        );
        pw.addEventListener(
            "blur",
            () => caps && caps.classList.remove("show"),
        );
    }
    loginForm.addEventListener("submit", function () {
        const btn = this.querySelector("[data-login-submit]");
        if (!btn || btn.classList.contains("is-loading")) return;
        btn.classList.add("is-loading");
        btn.disabled = true;
    });
    const card = document.querySelector(".login-card");
    if (card) {
        loginForm.querySelectorAll("input").forEach((el) => {
            el.addEventListener(
                "input",
                () => card.classList.remove("has-error"),
                { once: true },
            );
        });
    }
    const reduce = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    if (!reduce) {
        const petals = [...document.querySelectorAll(".sakura[data-parallax]")];
        let raf = 0;
        window.addEventListener(
            "pointermove",
            (e) => {
                if (raf) return;
                raf = requestAnimationFrame(() => {
                    raf = 0;
                    const x = e.clientX / window.innerWidth - 0.5;
                    const y = e.clientY / window.innerHeight - 0.5;
                    petals.forEach((p) => {
                        const m = parseFloat(p.dataset.parallax || "0.015");
                        p.style.setProperty(
                            "--px",
                            (x * m * 100).toFixed(2) + "px",
                        );
                        p.style.setProperty(
                            "--py",
                            (y * m * 100).toFixed(2) + "px",
                        );
                    });
                });
            },
            { passive: true },
        );
    }
}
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
$(document).on(
    "submit",
    "form[method=post]:not([data-ajax])",
    async function (event) {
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
    },
);
window.addEventListener("pageshow", () =>
    $(".busy")
        .removeClass("busy")
        .find("button")
        .prop("disabled", false)
        .removeClass("loading"),
);

(() => {
    const stamp = document.querySelector('meta[name="access-stamp"]')?.content;
    if (!stamp) return;
    let checking = false,
        lastActivity = Date.now();
    async function check() {
        if (
            checking ||
            document.hidden ||
            (Date.now() - lastActivity > 60000 &&
                !document.querySelector('#dashboard, #visit[data-monitor="1"]'))
        )
            return;
        checking = true;
        try {
            const response = await fetch("/session/status", {
                headers: { Accept: "application/json" },
                cache: "no-store",
            });
            if ([401, 403].includes(response.status)) {
                document.body.replaceChildren();
                location.replace("/login");
            } else if (response.ok) {
                const data = await response.json();
                if (data.stamp !== stamp) {
                    document.body.replaceChildren();
                    location.replace(data.landing);
                }
            }
        } catch {
            // Retry at the next interval when connectivity returns.
        } finally {
            checking = false;
        }
    }
    function resume() {
        const idle = Date.now() - lastActivity > 60000;
        lastActivity = Date.now();
        if (idle) check();
    }
    for (const event of ["pointerdown", "keydown", "scroll"])
        document.addEventListener(event, resume, { passive: true });
    document.addEventListener("visibilitychange", () => {
        if (!document.hidden) {
            lastActivity = Date.now();
            check();
        }
    });
    window.addEventListener("pageshow", (e) => {
        if (e.persisted) {
            lastActivity = Date.now();
            check();
        }
    });
    setInterval(check, 12000);
})();
