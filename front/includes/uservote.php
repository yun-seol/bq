<?php if (defined('USERVOTE_EMITTED')) { return; } define('USERVOTE_EMITTED', true); ?>
<div id="usevote" class="usevote">
        <div class="message">
            이 내용이 도움이 되었습니까?
        </div>
<script>
(function(){
  function bind(){
    var f = document.getElementById('usevote-form');
    if(!f) return false;
    f.addEventListener('submit', function(e){
      e.preventDefault();
      var checked = f.querySelector('input[name="rating"]:checked');
      var rating = checked ? parseInt(checked.value, 10) : 0;
      if(!rating){ alert('평가를 선택하세요.'); return; }
      var cEl = f.querySelector('#comment');
      var comment = cEl ? cEl.value : '';
      var payload = {
        rating: rating,
        comment: comment,
        page_path: location.pathname,
        page_title: document.title
      };
      fetch('/api/uservote/save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(function(r){ return r.json(); })
      .then(function(res){
        if(res && res.ok){
          f.reset();
          f.innerHTML = '<div class="vote-thanks"><span class="vote-thanks__icon" aria-hidden="true"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"><circle cx="12" cy="12" r="10" fill="#16a34a"></circle><path d="M16.5 9.5l-5.1 5.1L7.5 10.7" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg></span><span class="vote-thanks__text">소중한 의견 감사합니다.</span></div>';
        } else {
          alert('저장에 실패했습니다.');
        }
      })
      .catch(function(){ alert('네트워크 오류가 발생했습니다.'); });
    });
    return true;
  }
  if(!bind()){
    if(document.readyState === 'loading'){
      document.addEventListener('DOMContentLoaded', bind, { once: true });
    } else {
      bind();
    }
  }
})();
</script>
    <form id="usevote-form" class="usevote-form" action="#" method="post" onsubmit="return false">
            <fieldset class="rating-fieldset">
                <legend class="sr-only">도움 정도 선택</legend>
                <div class="rating-group" role="radiogroup" aria-label="도움 정도 선택">
                    <input type="radio" name="rating" id="rating-5" value="5" class="rating-input">
                    <label for="rating-5" class="rating-option" aria-label="아주 많이 도움이 됨">
                        <span class="stars" aria-hidden="true">
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                        </span>
                        <span class="rating-label">아주 많이 도움이 됨</span>
                    </label>

                    <input type="radio" name="rating" id="rating-4" value="4" class="rating-input">
                    <label for="rating-4" class="rating-option" aria-label="도움이 됨">
                        <span class="stars" aria-hidden="true">
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--empty">★</span>
                        </span>
                        <span class="rating-label">도움이 됨</span>
                    </label>

                    <input type="radio" name="rating" id="rating-3" value="3" class="rating-input">
                    <label for="rating-3" class="rating-option" aria-label="보통">
                        <span class="stars" aria-hidden="true">
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--empty">★</span>
                            <span class="star star--empty">★</span>
                        </span>
                        <span class="rating-label">보통</span>
                    </label>

                    <input type="radio" name="rating" id="rating-2" value="2" class="rating-input">
                    <label for="rating-2" class="rating-option" aria-label="조금 도움이 됨">
                        <span class="stars" aria-hidden="true">
                            <span class="star star--filled">★</span>
                            <span class="star star--filled">★</span>
                            <span class="star star--empty">★</span>
                            <span class="star star--empty">★</span>
                            <span class="star star--empty">★</span>
                        </span>
                        <span class="rating-label">조금 도움이 됨</span>
                    </label>

                    <input type="radio" name="rating" id="rating-1" value="1" class="rating-input">
                    <label for="rating-1" class="rating-option" aria-label="도움이 안 됨">
                        <span class="stars" aria-hidden="true">
                            <span class="star star--filled">★</span>
                            <span class="star star--empty">★</span>
                            <span class="star star--empty">★</span>
                            <span class="star star--empty">★</span>
                            <span class="star star--empty">★</span>
                        </span>
                        <span class="rating-label">도움이 안 됨</span>
                    </label>
                </div>
            </fieldset>
            <div class="comment">
                <label for="comment" class="sr-only">의견 남기기</label>
                <textarea name="comment" id="comment" cols="30" rows="6" placeholder="의견을 입력하세요"></textarea>
            </div>
            <div class="buttons">
                <button class="btn btn-primary" type="submit">제출</button>
            </div>
        </form>
</div>
    