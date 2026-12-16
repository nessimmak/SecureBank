import { Controller } from "@hotwired/stimulus";
import Chart from "chart.js/auto";

const COULEURS = [
    "#0d6efd",
    "#198754",
    "#ffc107",
    "#dc3545",
    "#0dcaf0",
    "#6f42c1",
];

/*
 * Dessine un graphique dans un <canvas> à partir de ses attributs data-chart-*.
 * Les données sont échappées par Twig : un texte piégé ne peut pas s'exécuter.
 */
export default class extends Controller {
    static values = {
        type: String,
        labels: Array,
        data: Array,
        label: String,
        colors: Array,
        horizontal: Boolean,
    };

    connect() {
        const circulaire = ["doughnut", "pie"].includes(this.typeValue);
        const couleurs = this.colorsValue.length ? this.colorsValue : COULEURS;

        this.chart = new Chart(this.element, {
            type: this.typeValue,
            data: {
                labels: this.labelsValue,
                datasets: [
                    {
                        label: this.labelValue,
                        data: this.dataValue,
                        backgroundColor: circulaire ? couleurs : couleurs[0],
                        borderWidth: circulaire ? 2 : 0,
                    },
                ],
            },
            options: {
                indexAxis: this.horizontalValue ? "y" : "x",
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: circulaire, position: "bottom" },
                },
                scales: circulaire
                    ? {}
                    : {
                          [this.horizontalValue ? "x" : "y"]: {
                              beginAtZero: true,
                              ticks: { precision: 0 },
                          },
                      },
            },
        });
    }

    disconnect() {
        this.chart?.destroy();
    }
}
