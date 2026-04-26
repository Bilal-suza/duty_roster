// ============================================================
//  assets/js/dashboard.js
//  Headmaster Dashboard — Charts na Stats Interactions
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // -------------------------------------------------------
    //  Grafu ya attendance ya wiki hii (Line Chart)
    // -------------------------------------------------------
    const attendanceCtx = document.getElementById('attendanceChart');

    if (attendanceCtx) {
        // Thamani hizi zitatoka database kupitia PHP baadaye
        const attendanceChart = new Chart(attendanceCtx, {
            type: 'line',
            data: {
                labels: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                datasets: [
                    {
                        label: 'Present',
                        data: [580, 612, 598, 601, 588],
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.08)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#059669',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Absent',
                        data: [42, 18, 24, 21, 34],
                        borderColor: '#dc2626',
                        backgroundColor: 'rgba(220, 38, 38, 0.06)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#dc2626',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Sick',
                        data: [8, 5, 12, 7, 4],
                        borderColor: '#f0a500',
                        backgroundColor: 'rgba(240, 165, 0, 0.06)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointBackgroundColor: '#f0a500',
                        fill: true,
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            font: {
                                family: 'Plus Jakarta Sans',
                                size: 12
                            },
                            usePointStyle: true,
                            pointStyleWidth: 8
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleFont: { family: 'Plus Jakarta Sans', size: 12 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans', size: 11 },
                            color: '#64748b'
                        }
                    },
                    y: {
                        grid: {
                            color: 'rgba(0,0,0,0.04)',
                            drawBorder: false
                        },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans', size: 11 },
                            color: '#64748b'
                        }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------
    //  Grafu ya duty completion (Doughnut Chart)
    // -------------------------------------------------------
    const dutyCtx = document.getElementById('dutyChart');

    if (dutyCtx) {
        const dutyChart = new Chart(dutyCtx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'In Progress', 'Pending'],
                datasets: [{
                    data: [18, 4, 3],
                    backgroundColor: ['#059669', '#2563a8', '#f0a500'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 16,
                            font: {
                                family: 'Plus Jakarta Sans',
                                size: 11
                            },
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        titleFont: { family: 'Plus Jakarta Sans', size: 12 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        padding: 12,
                        cornerRadius: 8
                    }
                }
            }
        });
    }

    // -------------------------------------------------------
    //  Animate stat cards zinapoload ukurasa
    // -------------------------------------------------------
    function animateValue(element, start, end, duration) {
        if (!element) return;
        const range    = end - start;
        const minTimer = 50;
        let stepTime   = Math.abs(Math.floor(duration / range));
        stepTime        = Math.max(stepTime, minTimer);

        const startTime = new Date().getTime();
        const endTime   = startTime + duration;
        let timer;

        function run() {
            const now      = new Date().getTime();
            const remaining = Math.max((endTime - now) / duration, 0);
            const value    = Math.round(end - (remaining * range));
            element.textContent = value.toLocaleString();
            if (value === end) {
                clearInterval(timer);
            }
        }

        timer = setInterval(run, stepTime);
        run();
    }

    // Cheza animation kwa kila stat card iliyowekwa data-value
    const statValues = document.querySelectorAll('.stat-value[data-value]');
    statValues.forEach(function (el) {
        const target = parseInt(el.getAttribute('data-value'));
        animateValue(el, 0, target, 1200);
    });

    // -------------------------------------------------------
    //  Attendance bar — animate upana wake
    // -------------------------------------------------------
    const attBarFill = document.querySelector('.att-bar-fill');
    if (attBarFill) {
        const percentage = attBarFill.getAttribute('data-percentage') || 0;
        setTimeout(function () {
            attBarFill.style.width = percentage + '%';
        }, 300);
    }

    // -------------------------------------------------------
    //  Auto-refresh takwimu kila dakika 5
    // -------------------------------------------------------
    setInterval(function () {
        // Baadaye tutaunganisha na API endpoint ya PHP
        // fetchDashboardStats();
    }, 5 * 60 * 1000);

});
