<x-error-page
    status="419"
    title="ページの有効期限が切れました"
    message="安全のため、ページを再読み込みしてからもう一度お試しください。"
    action-label="ページを再読み込み"
    :action-url="url()->current()"
/>
