(() => {
    const root = document.getElementById("access");
    let dirty = false;
    const permissions = () => [...root.querySelectorAll(".permission input")];
    const visible = () =>
        permissions().filter(
            (input) =>
                !input.disabled &&
                !input.closest("tbody").hidden &&
                !input.closest("tr").hidden &&
                !input.closest("label").hidden,
        );
    function state(control, inputs) {
        const n = inputs.filter((i) => i.checked).length;
        control.checked = n > 0 && n === inputs.length;
        control.indeterminate = n > 0 && n < inputs.length;
        control.disabled = !inputs.length;
    }
    function recount() {
        const all = permissions(),
            scope = visible();
        $("#perm-count").text(
            all.filter((i) => i.checked).length + " / " + all.length + " izin",
        );
        dirty = all.some((i) => i.checked !== i.defaultChecked);
        all.forEach((i) =>
            i
                .closest("label")
                .classList.toggle("changed", i.checked !== i.defaultChecked),
        );
        $("[data-column]").each(function () {
            state(
                this,
                scope.filter((i) => i.dataset.action === this.dataset.column),
            );
        });
        $("[data-module-toggle]").each(function () {
            state(
                this,
                scope.filter(
                    (i) => i.closest("tbody") === this.closest("tbody"),
                ),
            );
        });
        $("#matrix .actions button").prop("disabled", !dirty);
    }
    function guard() {
        return (
            !dirty ||
            window.confirm(
                "Ada izin yang belum disimpan. Tinggalkan perubahan?",
            )
        );
    }
    window.addEventListener("beforeunload", (e) => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = "";
        }
    });
    $(root)
        .on("input", "#role-search", function () {
            const q = this.value.toLowerCase();
            $(".role-card").each(function () {
                this.hidden = !this.querySelector("a")
                    .textContent.toLowerCase()
                    .includes(q);
            });
        })
        .on("input", "#perm-search", function () {
            const q = this.value.trim().toLowerCase();
            $("#matrix tbody").each(function () {
                const whole = this.dataset.module.includes(q);
                let found = false;
                $(this)
                    .find(".permission input")
                    .each(function () {
                        const match =
                            whole ||
                            this.value.includes(q) ||
                            this.dataset.title.includes(q);
                        this.closest("label").hidden = !match;
                        if (match) found = true;
                    });
                this.hidden = !found;
                $(this).find(".special").prop("hidden", false);
                $(this).find(".fold").attr("aria-expanded", "true");
            });
            recount();
        })
        .on("click", ".fold", function () {
            const tr = this.closest("tbody").querySelector(".special");
            tr.hidden = !tr.hidden;
            this.ariaExpanded = String(!tr.hidden);
            recount();
        })
        .on("change", "#matrix input[type=checkbox]", function () {
            if (!this.name)
                for (const input of visible()) {
                    if (
                        this.dataset.column
                            ? this.dataset.column === input.dataset.action
                            : this.closest("tbody") === input.closest("tbody")
                    )
                        input.checked = this.checked;
                }
            recount();
        })
        .on("click", "[data-all]", function () {
            for (const i of visible()) i.checked = this.dataset.all === "1";
            recount();
        })
        .on("reset", "#matrix", () => setTimeout(recount, 0));
    $(root)
        .on("click", "[data-open]", function () {
            const dialog = document.getElementById(this.dataset.open),
                form = dialog.querySelector("form");
            const record = JSON.parse(
                this.closest("[data-record]")?.dataset.record || "{}",
            );
            if (this.dataset.title)
                dialog.querySelector("h2").textContent = this.dataset.title;
            dialog
                .querySelectorAll("[data-text]")
                .forEach(
                    (el) => (el.textContent = record[el.dataset.text] || "—"),
                );
            if (form) {
                form.reset();
                form.action = this.dataset.url;
                $(form).find(".field-error").remove();
                $(form).find("[aria-invalid]").removeAttr("aria-invalid");
                const edit = !!this.closest("tr");
                $(form)
                    .find("[data-create]")
                    .prop("hidden", edit)
                    .find("input")
                    .prop("disabled", edit);
                for (const el of form.querySelectorAll("[name]")) {
                    if (el.name === "roles[]") {
                        const ids = (record.roles || []).map(String);
                        const select = el.tomselect;
                        for (const option of Object.values(select.options)) {
                            option.disabled =
                                option.inactive === "1" &&
                                !ids.includes(option.value);
                        }
                        select.clearCache();
                        select.setValue(ids, true);
                        continue;
                    }
                    if (el.name === "copy") {
                        el.value = this.dataset.copy ? record.id : "";
                        continue;
                    }
                    if (el.type === "hidden") continue;
                    if (el.type === "checkbox")
                        el.checked = Boolean(record.active ?? true);
                    else el.value = record[el.name] ?? "";
                    if (el.name === "name" && this.dataset.copy)
                        el.value += " (Salinan)";
                }
            }
            dialog.showModal();
        })
        .on("click", "[data-close]", function () {
            this.closest("dialog").close();
        })
        .on("change", "form[data-confirm] [role=switch]", function () {
            this.form.requestSubmit();
        });
    async function refresh(url) {
        const response = await fetch(url, {
            headers: { "X-Requested-With": "XMLHttpRequest" },
        });
        const next = new DOMParser()
            .parseFromString(await response.text(), "text/html")
            .querySelector("#access");
        if (!next) return location.reload();
        root.replaceChildren(...next.childNodes);
        if (url !== location.href) history.replaceState(null, "", url);
        lucide.createIcons();
        recount();
    }
    root.addEventListener("submit", async (e) => {
        const form = e.target;
        if (!form.matches("[data-ajax]")) return;
        e.preventDefault();
        if (form.classList.contains("busy")) return;
        if (form.id !== "matrix" && !guard()) {
            form.reset();
            return;
        }
        const modal = form.closest("dialog");
        if (form.dataset.confirm) {
            const result = await alertBox({
                target: modal || document.body,
                titleText: form.dataset.confirm,
                showCancelButton: true,
                confirmButtonText: "Lanjutkan",
                cancelButtonText: "Batal",
                focusCancel: true,
            });
            if (!result.isConfirmed) {
                form.reset();
                return;
            }
        }
        const data = new FormData(form);
        if (form.dataset.method) data.set("_method", form.dataset.method);
        form.classList.add("busy");
        const submit =
            e.submitter ||
            form.querySelector(
                "button[type=submit],button:not([type]),input[role=switch]",
            );
        if (submit) submit.disabled = true;
        e.submitter?.classList.add("loading");
        $(form).find(".field-error").remove();
        $(form).find("[aria-invalid]").removeAttr("aria-invalid");
        try {
            const response = await fetch(form.action, {
                method: "POST",
                body: data,
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document.querySelector(
                        "meta[name=csrf-token]",
                    ).content,
                },
            });
            const result = await response.json();
            if (!response.ok) {
                for (const [key, errors] of Object.entries(
                    result.errors || {},
                )) {
                    const el =
                        form.querySelector(
                            '[name="' +
                                CSS.escape(key.split(".")[0]) +
                                '"]:not([type=hidden])',
                        ) || form.querySelector('select[name="roles[]"]');
                    if (el) {
                        el.setAttribute("aria-invalid", "true");
                        $('<small class="field-error">')
                            .text(errors[0])
                            .appendTo(el.closest("label"));
                    }
                }
                if (form.querySelector("[role=switch]") && !modal) form.reset();
                throw Error(
                    response.status === 403
                        ? "Anda tidak berwenang melakukan tindakan ini."
                        : result.message || "Gagal menyimpan.",
                );
            }
            modal?.close();
            dirty = false;
            await refresh(result.url || location.href);
            alertBox({
                toast: true,
                position: "top-end",
                icon: "success",
                titleText: result.message,
                showConfirmButton: false,
                timer: 2600,
            });
        } catch (error) {
            alertBox({
                target: modal || document.body,
                toast: true,
                position: "top-end",
                icon: "error",
                titleText: error.message,
                showConfirmButton: false,
                timer: 4000,
            });
        } finally {
            if (submit) submit.disabled = false;
            form.classList.remove("busy");
            e.submitter?.classList.remove("loading");
        }
    });
    recount();
})();
