document.addEventListener('DOMContentLoaded', () => {
    const toasts = document.querySelectorAll('.app-toast');

    toasts.forEach((toast) => {
        const closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                toast.remove();
            });
        }

        setTimeout(() => {
            toast.remove();
        }, 4000);
    });

    const chartEl = document.getElementById('roomCapacityChart');
    if (chartEl && typeof window.Chart === 'function') {
        const labels = JSON.parse(chartEl.dataset.labels || '[]');
        const capacities = JSON.parse(chartEl.dataset.capacity || '[]');
        const attendees = JSON.parse(chartEl.dataset.attendees || '[]');

        const attendeeColors = attendees.map((count, idx) =>
            count > capacities[idx] ? 'rgba(220, 53, 69, 0.85)' : 'rgba(40, 167, 69, 0.85)'
        );

        new window.Chart(chartEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Attendees',
                        data: attendees,
                        backgroundColor: attendeeColors,
                    },
                    {
                        label: 'Capacity',
                        data: capacities,
                        backgroundColor: 'rgba(0, 123, 255, 0.65)',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true
                        }
                    }]
                }
            }
        });
    }
});
