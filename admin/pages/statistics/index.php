<?php
/**
 * 접속 통계 페이지
 */
$pageTitle = '접속 통계';
$currentPage = 'statistics/list';
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Auth.php';

// 인증 확인
$db = Database::getInstance();
$auth = new Auth($db);
if (!$auth->isLoggedIn()) {
    header('Location: /admin/login.php');
    exit;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="main-content">
    <h1>접속통계</h1>
    <div class="mb-3">
        <select id="period" class="form-select" onchange="loadStatistics()">
            <option value="daily">일별</option>
            <option value="monthly">월별</option>
            <option value="quarterly">분기별</option>
            <option value="yearly">연도별</option>
        </select>
    </div>
    <div class="row">
        <div class="col-md-12">
            <canvas id="statisticsChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let statisticsChart;

function loadStatistics() {
    const period = document.getElementById('period').value;
    fetch(`/admin/api/statistics?period=${period}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const labels = data.labels;
                const values = data.values;
                const ctx = document.getElementById('statisticsChart').getContext('2d');
                if (statisticsChart) {
                    statisticsChart.destroy();
                }
                statisticsChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '접속 수',
                            data: values,
                            borderColor: 'rgb(75, 192, 192)',
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            title: {
                                display: true,
                                text: `${period} 접속통계`
                            }
                        }
                    }
                });
            } else {
                alert('통계를 불러오는 중 오류가 발생했습니다.');
            }
        });
}

document.addEventListener('DOMContentLoaded', loadStatistics);
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
