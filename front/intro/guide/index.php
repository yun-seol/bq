<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>

<div class="content-section">
    <div class="container">
    <span class="page-top-label">Botanical Garden</span>
    <h4 class="page-top-title">이용 안내</h4>
    <p class="page-top-subtitle">방문 전 확인하는 즐거운 관람 준비</p>
    <h5 class="page-top-content">안전하고 쾌적한 식물원 이용을 위한 필수 정보 및 예약 절차 안내</h5>

        <div class="content-grid mt-5">               
            <main class="main-content">
               
                <div class="page-top-image">
                    <img src="/assets/images/landscape.jpg" alt="">
                </div>

                <div class="guide-section-grid">
                    <div class="guide-section-title">
                        <h3 class="content-subtitle">이용 안내</h3>
                    </div>
                    <div class="guide-section-content">
                        <div class="content-text">
                            <ul>
                                <li><strong>위치</strong>: 포항시 북구 양덕동 581번지</li>
                                <li><strong>면적</strong>: 4,211.54㎡</li>
                                <li><strong>운영일</strong>: 화요일~일요일</li>
                                <li><strong>휴관일</strong>: 매주 월요일, 1월 1일, 설날,추석 당일</li>
                            </ul>
                            <p class="text-note">※ 월요일이 공휴일인 경우, 그 다음 날의 첫 번째 평일</p>
                        </div>
                    </div>
                </div>
                
                <div class="guide-section-grid">
                    <div class="guide-section-title">
                        <h3 class="content-subtitle">운영시간 안내</h3>
                    </div>
                    <div class="guide-section-content">
                        <table class="content-table">
                            <thead>
                                <tr>
                                    <th>구분</th>
                                    <th>입장시간</th>
                                    <th>관람시간</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>하절기 (3월~10월)</td>
                                    <td>09:00~17:00</td>
                                    <td>09:00~18:00</td>
                                </tr>
                                <tr>
                                    <td>동절기 (11월~2월)</td>
                                    <td>09:00~16:00</td>
                                    <td>09:00~17:00</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="guide-section-grid">
                    <div class="guide-section-title">
                        <h3 class="content-subtitle" id="fees">이용요금</h3>
                    </div>
                    <div class="guide-section-content">
                        <table class="content-table">
                            <thead>
                                <tr>
                                    <th>구분</th>
                                    <th>개인(원/인)</th>
                                    <th>단체(20명 이상)</th>
                                    <th>비고</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>어린이</td>
                                    <td>1,500</td>
                                    <td>1,000</td>
                                    <td>4세 이상 12세 이하</td>
                                </tr>
                                <tr>
                                    <td>청소년·군인</td>
                                    <td>2,000</td>
                                    <td>1,500</td>
                                    <td>신분증 소지자에 한함</td>
                                </tr>
                                <tr>
                                    <td>일반</td>
                                    <td>3,000</td>
                                    <td>2,000</td>
                                    <td>19세 이상 64세 이하</td>
                                </tr>
                                <tr>
                                    <td>포항시민</td>
                                    <td>1,500</td>
                                    <td>—</td>
                                    <td>주민등록상 포항시에 주소를 둔 사람</td>
                                </tr>
                                <tr>
                                    <td>다자녀 가구(포항시)</td>
                                    <td>1,000</td>
                                    <td>—</td>
                                    <td>포항시 인구정책 기본 조례 해당</td>
                                </tr>
                            </tbody>
        
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-note">*다자녀가구 포항시에 주소지를 두고 2명 이상의 자녀를 출산 또는 입양하여 양육하는 가구. 이 경우 자녀 중 1명 이상은 19세 미만</td>
                                </tr>
                                </tfoot>
                        </table>
                    </div>
                </div>

                <div class="guide-section-grid">
                    <div class="guide-section-title">
                        <h3 class="content-subtitle" id="fees">입장료 면제 기준<br/>(해당증명서 제시 필요)</h3>
                    </div>
                    <div class="guide-section-content">
                        <div class="content-text">
                            <ul>
                                <li>국빈，외교사절단 및 그 수행자</li>
                                <li> '만 4세', '만 65세'</li>
                                <li>공무수행을 위하여 출입하는 사람</li>
                                <li>장애인복지법에 따라 등록된 장애인으로서 장애인 복지카드를 소지한 사람. 이 경우 동행 보호자 1명을 포함한다.</li>
                                <li>국민기초생활 보장법에 따른 수급자</li>
                                <li>국가유공자 등 예우 및 지원에 관한 법률에 따라 등록된 국가유 공자와 그 유족 또는 가족</li>
                                <li>독립유공자예우에 관한 법률에 따라 등록된 독립유공자와 그 유 족 또는 가족</li>
                                <li>참전유공자 예우 및 단체설립에 관한 법률에 따라 등록된 참전 유공자</li>
                                <li>고엽제후유의증 등 환자지원 및 단체설립에 관한 법률」에 따른 고엽제후유증환자，고엽제후유의증환자 및 고엽제후유증 2세 환자</li>
                                <li>5、18민주유공자예우 및 단체설립에 관한 법률」에 따라 등록된 5、18민주유공자와 그 유족 또는 가족</li>
                                <li>특수임무유공자 예우 및 단체설립에 관한 법률」에 따라 등록된 특수임무유공자와 그 유족 또는 가족</li>
                                <li>의사상자 등 예우 및 지원에 관한 법률」에 따른 의상자와 그 유 족 또는 가족</li>
                                <li>국군포로의 송환 및 대우 등에 관한 법률」에 따라 등록된 등록 포로와 포로가족</li>
                                <li>포항시 병역명문가 예우 및 지원에 관한 조례」제6조에 따른 예우대상자와 예우대상자 가족</li>
                                <li>보훈보상대상자 지원에 관한 법률」제2조에 따른 보훈보상대 상자와 그 유족 또는 가족</li>
                                <li>그 밖에 시장이 입장료의 면제가 필요하다고 인정하는 자</li>
                            </ul>
                        </div>
                        <div class="content-text">
                            <ul>
                                <li class="font-color-red">포항시민. 다자녀: 주민등록등본 지참</li>
                                <li class="font-color-red">다자녀의 경우 최근 3개월 이내 등본 지참</li>
                                <li class="font-color-red">무료 관람 대상자는 관련 서류를 제시해주시기 바랍니다.</li>
                            </ul>
                            
                        </div>
                    </div>
                </div>                
            </main>

           
        </div>
    </div>
</div>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
