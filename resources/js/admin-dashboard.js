function initRevenueWidget() {
    const widget = document.querySelector("[data-revenue-widget]");
    if (!widget) return;

    const chart = widget.querySelector("[data-revenue-chart]");
    const empty = widget.querySelector("[data-revenue-empty]");
    const total = widget.querySelector("[data-revenue-total]");
    const count = widget.querySelector("[data-revenue-count]");
    const label = widget.querySelector("[data-revenue-label]");
    const exportLink = widget.querySelector("[data-revenue-export]");
    const controls = [...widget.querySelectorAll("[data-revenue-period]")];
    const money = new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0,
    });

    const renderChart = (points) => {
        const width = 800;
        const height = 270;
        const margin = { top: 16, right: 20, bottom: 42, left: 62 };
        const plotWidth = width - margin.left - margin.right;
        const plotHeight = height - margin.top - margin.bottom;
        const max = Math.max(1, ...points.map((point) => Number(point.amount)));
        const positions = points.map((point, index) => ({
            x: margin.left + (points.length <= 1 ? plotWidth / 2 : index * plotWidth / (points.length - 1)),
            y: margin.top + plotHeight - Number(point.amount) / max * plotHeight,
            point,
        }));
        const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        svg.setAttribute("viewBox", `0 0 ${width} ${height}`);
        svg.setAttribute("role", "img");
        svg.setAttribute("aria-label", "Grafik pemasukan berdasarkan periode");
        svg.setAttribute("preserveAspectRatio", "none");

        for (let index = 0; index <= 4; index += 1) {
            const y = margin.top + plotHeight * index / 4;
            const line = document.createElementNS(svg.namespaceURI, "line");
            line.setAttribute("x1", margin.left);
            line.setAttribute("x2", width - margin.right);
            line.setAttribute("y1", y);
            line.setAttribute("y2", y);
            line.setAttribute("class", "revenue-grid-line");
            svg.append(line);
        }

        if (positions.some((position) => Number(position.point.amount) > 0)) {
            const linePoints = positions.map((position) => `${position.x},${position.y}`).join(" ");
            const area = document.createElementNS(svg.namespaceURI, "polygon");
            area.setAttribute(
                "points",
                `${margin.left},${margin.top + plotHeight} ${linePoints} ${width - margin.right},${margin.top + plotHeight}`,
            );
            area.setAttribute("class", "revenue-area");
            svg.append(area);

            const line = document.createElementNS(svg.namespaceURI, "polyline");
            line.setAttribute("points", linePoints);
            line.setAttribute("class", "revenue-line");
            svg.append(line);

            positions.forEach((position) => {
                const dot = document.createElementNS(svg.namespaceURI, "circle");
                dot.setAttribute("cx", position.x);
                dot.setAttribute("cy", position.y);
                dot.setAttribute("r", "3");
                dot.setAttribute("class", "revenue-point");
                svg.append(dot);
            });
        }

        const stride = Math.max(1, Math.ceil(points.length / 6));
        positions.forEach((position, index) => {
            if (index % stride !== 0 && index !== positions.length - 1) return;
            const text = document.createElementNS(svg.namespaceURI, "text");
            text.setAttribute("x", position.x);
            text.setAttribute("y", height - 12);
            text.setAttribute("text-anchor", "middle");
            text.setAttribute("class", "revenue-axis-label");
            text.textContent = position.point.label;
            svg.append(text);
        });

        chart.replaceChildren(svg);
    };

    const render = (report) => {
        total.textContent = money.format(Number(report.total));
        count.textContent = new Intl.NumberFormat("id-ID").format(report.transactionCount);
        label.textContent = report.periodLabel;
        empty.hidden = Number(report.transactionCount) > 0;
        chart.hidden = Number(report.transactionCount) === 0;
        chart.setAttribute("aria-label", `Grafik pemasukan, ${report.periodLabel}`);
        renderChart(report.points || []);
        controls.forEach((control) => {
            control.setAttribute("aria-pressed", String(control.dataset.revenuePeriod === report.period));
        });
        const exportUrl = new URL(widget.dataset.exportUrl, window.location.origin);
        exportUrl.searchParams.set("period", report.period);
        exportLink.href = exportUrl.toString();
    };

    render(window.adminRevenueInitial);
    controls.forEach((control) => {
        control.addEventListener("click", async () => {
            const period = control.dataset.revenuePeriod;
            if (control.getAttribute("aria-pressed") === "true") return;
            controls.forEach((item) => { item.disabled = true; });
            try {
                const url = new URL(widget.dataset.dataUrl, window.location.origin);
                url.searchParams.set("period", period);
                const response = await fetch(url, {
                    headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
                    credentials: "same-origin",
                });
                const result = await response.json();
                if (!response.ok) throw new Error(result.message || "Grafik pemasukan gagal dimuat.");
                render(result);
            } catch (error) {
                window.alert(error.message || "Grafik pemasukan gagal dimuat.");
            } finally {
                controls.forEach((item) => { item.disabled = false; });
            }
        });
    });
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initRevenueWidget);
} else {
    initRevenueWidget();
}
