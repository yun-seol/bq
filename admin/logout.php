<?php
/**
 * Admin Logout
 * 세션을 정리하고 관리자 로그인 페이지로 이동합니다.
 */

// 세션 시작 (이미 시작되어 있지 않다면)
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

// 관리자 인증 관련 세션 키 정리
unset($_SESSION['admin_user']);        // Auth.php 사용 키
unset($_SESSION['user_id']);           // API BaseController 폴백용
unset($_SESSION['user_role']);         // API BaseController 폴백용
unset($_SESSION['api_key']);           // 혹시 세션에 저장한 경우

// 모든 세션 데이터 삭제를 원할 경우 주석 해제
// $_SESSION = [];

// 세션 쿠키 무효화
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// 세션 완전 종료
@session_destroy();

// 캐시 무효화 헤더 (선택)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// 로그인 페이지로 리다이렉트
header('Location: login.php');
exit;
