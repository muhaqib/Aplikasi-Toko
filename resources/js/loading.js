// A page change and a background request can overlap.
const root = document.documentElement
const pending = new Set()
let finishNavigation
let timeout

export function loading() {
    const token = Symbol()
    pending.add(token)
    root.classList.add('pos-loading')
    return () => {
        pending.delete(token)
        if (!pending.size) root.classList.remove('pos-loading')
    }
}

function resetNavigation() {
    clearTimeout(timeout)
    finishNavigation?.()
    finishNavigation = null
    document.querySelector('[data-login-form]')?.removeAttribute('aria-busy')
    root.classList.remove('pos-signing-in')
}

export function navigating(login = false) {
    if (finishNavigation) return
    finishNavigation = loading()
    if (login) {
        root.classList.add('pos-signing-in')
        document.querySelector('[data-login-form]')?.setAttribute('aria-busy', 'true')
    }
    // Recover if the user stops the browser before it replaces the page.
    timeout = setTimeout(resetNavigation, 15000)
}

window.addEventListener('click', event => {
    const link = event.target.closest?.('a[href]')
    if (!link || event.defaultPrevented || event.button !== 0 ||
        event.ctrlKey || event.metaKey || event.altKey || event.shiftKey ||
        link.hasAttribute('download') || (link.target && link.target !== '_self') ||
        link.origin !== location.origin || link.hash) return
    navigating()
})

window.addEventListener('submit', event => {
    if (event.defaultPrevented) return
    const form = event.target
    if (form.matches('[data-login-form]')) {
        if (finishNavigation) event.preventDefault()
        else navigating(true)
    } else if (form.matches('[action="/logout"]')) {
        navigating()
    }
})

window.addEventListener('beforeunload', event => {
    if (event.defaultPrevented) resetNavigation()
})
window.addEventListener('keydown', event => {
    if (event.key === 'Escape') resetNavigation()
})
window.addEventListener('pagehide', resetNavigation)
window.addEventListener('pageshow', event => {
    if (event.persisted) {
        pending.clear()
        root.classList.remove('pos-loading')
        resetNavigation()
    }
})
