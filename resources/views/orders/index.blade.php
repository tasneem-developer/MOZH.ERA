<div>
    <!-- It is not the man who has too little, but the man who craves more, that is poor. - Seneca -->
</div>
\Mail::raw('اختبار البريد من متجر مزهرة', function ($message) {
    $message->to('ضعي-بريدك-المستقبل@gmail.com')
        ->subject('MOZH.ERA Test');
});
