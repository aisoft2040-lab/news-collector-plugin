(function($){
    window.NC_collect = function(sources){
        if(!Array.isArray(sources)) sources = [];
        const $btn = $(event.target);
        const original = $btn.text();
        $btn.prop('disabled', true).text('수집 중...');
        $.post(NCCollector.ajax, {
            action: 'nc_collect',
            nonce: NCCollector.nonce,
            sources: JSON.stringify(sources)
        }).done(function(resp){
            if(resp.success){
                alert('✅ 수집 완료');
                location.reload();
            } else {
                alert('❌ 실패: ' + (resp.data && resp.data.errors ? resp.data.errors.join(', ') : '알 수 없음'));
            }
        }).fail(function(){
            alert('❌ 네트워크 오류');
        }).always(function(){
            $btn.prop('disabled', false).text(original);
        });
    };
})(jQuery);