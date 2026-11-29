<x-error-page
    status="503"
    title="ただいまメンテナンス中です"
    message="サービスを一時的に停止しています。しばらくしてからもう一度お試しください。"
    action-label="再読み込み"
    :action-url="url()->current()"
/>
