<x-error-page
    status="429"
    title="アクセスが集中しています"
    message="短時間に多数のリクエストがありました。しばらく待ってからもう一度お試しください。"
    :action-url="url('/')"
/>
