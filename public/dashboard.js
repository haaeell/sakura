let chart;
let range =
    { day: "Harian", month: "Bulanan", year: "Tahunan" }[
        $("[name=period]").val()
    ] || "Mingguan";
function render() {
    const area = document.querySelector("#chart");
    if (!area) return;
    const data = JSON.parse(area.dataset.values)[range];
    const labels =
        {
            Mingguan: ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"],
            Tahunan: "Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des".split(
                " ",
            ),
        }[range] ||
        data.Umum.map((_, i) =>
            range === "Harian"
                ? String(i).padStart(2, "0") + ":00"
                : String(i + 1),
        );
    $(".ranges button").each(function () {
        $(this)
            .toggleClass("selected", this.textContent === range)
            .attr("aria-pressed", this.textContent === range);
    });
    const color = (name) =>
        getComputedStyle(area)
            .getPropertyValue("--" + name)
            .trim();
    const max = Math.max(...data.Umum, ...data.MCU);
    area.classList.toggle("empty-chart", max === 0);
    if (chart) chart.destroy();
    chart = new ApexCharts(area, {
        chart: {
            type: "area",
            height: 218,
            fontFamily: "Jakarta",
            foreColor: color("secondary"),
            toolbar: { show: false },
            zoom: { enabled: false },
            animations: { speed: 350 },
        },
        series: Object.entries(data).map(([name, data]) => ({ name, data })),
        colors: [color("primary"), color("purple")],
        legend: { show: false },
        dataLabels: { enabled: false },
        stroke: { curve: "smooth", width: 3 },
        fill: {
            type: "gradient",
            gradient: { opacityFrom: 0.28, opacityTo: 0.02 },
        },
        grid: {
            borderColor: color("border"),
            strokeDashArray: 4,
            padding: { left: 8, right: 14 },
        },
        tooltip: {
            theme: root.classList.contains("dark") ? "dark" : "light",
            shared: true,
            intersect: false,
            y: { formatter: (n) => n + " kunjungan" },
        },
        xaxis: {
            categories: labels,
            tickAmount: Math.min(
                labels.length - 1,
                area.offsetWidth < 420 ? 5 : 11,
            ),
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: { rotate: 0, style: { fontSize: "11px" } },
        },
        yaxis: {
            min: 0,
            max: Math.max(1, Math.ceil(max / 5)) * 5,
            tickAmount: 5,
            labels: { formatter: (n) => Math.round(n) },
        },
    });
    chart.render();
}
function tableLabels() {
    const headings = $("#patients th")
        .map((_, th) => th.textContent)
        .get();
    $("#patients tr").each(function () {
        $(this)
            .find("td:not(:first-child,:last-child)")
            .each((i, td) => (td.dataset.label = headings[i + 1]));
    });
}
render();
tableLabels();
$(document)
    .on("theme", render)
    .on("click", ".ranges button", function () {
        range = this.textContent;
        render();
    })
    .on("click", "#filter-toggle", function () {
        $("#options").prop("hidden", !$("#options").prop("hidden"));
        this.ariaExpanded = String(!$("#options").prop("hidden"));
    })
    .on("submit", "#filters", () => $("#patients").addClass("fetching"));
window.addEventListener("pageshow", () =>
    $("#patients").removeClass("fetching"),
);
let refreshing = false;
setInterval(() => {
    if (document.hidden || refreshing) return;
    refreshing = true;
    $.get(location.href, (html) => {
        const page = $("<div>").append($.parseHTML(html));
        if (!page.find("#dashboard").length) return location.reload();
        for (const selector of [
            ".metrics",
            ".division",
            ".scroll",
            ".pages",
            "#patients h2",
            "#activity .popup",
        ]) {
            $(selector).each(function (i) {
                const next = page.find(selector).eq(i);
                if (next.length && !this.contains(document.activeElement))
                    $(this).html(next.html());
            });
        }
        const values = page.find("#chart").attr("data-values");
        if (values && values !== $("#chart").attr("data-values")) {
            $("#chart").attr("data-values", values);
            render();
        }
        if (page.find("#activity .dot").length && !$("#activity .dot").length)
            $("#activity summary").append('<b class="dot"></b>');
        tableLabels();
        lucide.createIcons();
    }).always(() => (refreshing = false));
}, 15000);
