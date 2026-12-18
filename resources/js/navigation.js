import Alpine from 'alpinejs'
import { loading } from './loading'

let request
let position
let currentPath
const page = () => document.querySelector('main.page')
const menu = 'aside nav a'

function cancelPending() {
    request?.abort()
    request = null
    page().inert = false
    page().removeAttribute('aria-busy')
}

function canLeave() {
    const state = Alpine.$data(page())
    if (state.busy || state.processing) return false
    if (state.isSale && state.items.length && !state.form.parent) {
        return confirm('Pindah halaman? Keranjang aktif yang sudah disinkronkan akan tetap tersedia. Gunakan Simpan Dulu untuk menyimpan seluruh detail.')
    }
    return !(state.dirty || state.paste || state.nominal) || confirm('Buang perubahan yang belum disimpan?')
}

function selectPage(path) {
    Alpine.$data(document.body).expanded = path.split('/')[1]
    const home=document.querySelector('aside .dashboard-link')
    if(path==='/')home.setAttribute('aria-current','page')
    else home.removeAttribute('aria-current')
    for (const link of document.querySelectorAll(menu)) {
        const selected = link.pathname === path
        link.classList.toggle('selected', selected)
        if (selected) link.setAttribute('aria-current', 'page')
        else link.removeAttribute('aria-current')
        const icon = link.querySelector('i')
        icon.classList.toggle('fa-circle-check', selected)
        icon.classList.toggle('fa-circle', !selected)
    }
}

async function visit(url, mode, destination) {
    request?.abort()
    const controller = new AbortController()
    request = controller
    const finish = loading()
    const previous = page()
    previous.inert = true
    previous.setAttribute('aria-busy', 'true')
    const timer = setTimeout(() => controller.abort(), 20000)
    try {
        const response = await fetch(url, {
            signal: controller.signal,
            cache: 'no-store',
            headers: { Accept: 'text/html' },
        })
        const html = await response.text()
        if (request !== controller) return
        const next = new DOMParser().parseFromString(html, 'text/html')
        const content = next.querySelector('main.page[x-data]')
        const target = new URL(response.url)
        // A new session or changed permissions require fresh account controls.
        if (!response.ok || !content || next.body.dataset.shell !== document.body.dataset.shell) {
            location.assign(target.href)
            return
        }
        if (mode === 'push' && target.href !== location.href) {
            history.pushState({ posIndex: ++position }, '', target)
        } else if (mode === 'pop') {
            position = destination
            if (target.href !== location.href) history.replaceState({ posIndex: position }, '', target)
        }
        currentPath = target.pathname
        const replacement = document.importNode(content, true)
        Alpine.mutateDom(() => {
            Alpine.destroyTree(previous)
            previous.replaceWith(replacement)
            Alpine.initTree(replacement)
        })
        const footer = document.querySelector('footer')
        if(footer && next.querySelector('footer'))footer.replaceWith(document.importNode(next.querySelector('footer'),true))
        document.title = next.title
        selectPage(currentPath)
        const badge = document.querySelector('header small')
        if (badge) badge.textContent = next.querySelector('header small')?.textContent ?? ''
        if (innerWidth < 992) Alpine.$data(document.body).closed = true
        if (mode !== 'refresh') {
            window.scrollTo(0, 0)
            replacement.querySelector('h1')?.focus({ preventScroll: true })
        }
    } catch {
        if (request !== controller) return
        if (mode === 'refresh' || !previous.isConnected) {
            location.reload()
        } else {
            if (mode === 'pop') history.go(position - destination)
            alert('Halaman gagal dimuat. Periksa koneksi dan coba lagi.')
        }
    } finally {
        clearTimeout(timer)
        finish()
        if (request === controller) {
            request = null
            previous.inert = false
            previous.removeAttribute('aria-busy')
        }
    }
}

export function openTrade(path) {
    return visit(new URL(path,location.origin).href, 'push')
}

export function refreshContent() {
    return visit(location.href, 'refresh')
}

export function installNavigation() {
    if (!page()) return
    position = history.state?.posIndex ?? 0
    currentPath = location.pathname
    history.replaceState({ posIndex: position }, '', location.href)
    history.scrollRestoration = 'manual'

    document.addEventListener('click', event => {
        const link = event.target.closest?.('a[href]')
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ||
            link.target || link.hash || link.hasAttribute('download') ||
            link.origin !== location.origin ||
            !(/^\/(master|transaksi|laporan|grafik|karyawan|biaya|pengaturan|histori|aktiva)\//.test(link.pathname) || link.pathname === '/')) return
        event.preventDefault()
        if (link.href === location.href && location.pathname === currentPath) {
            cancelPending()
            if (innerWidth < 992) Alpine.$data(document.body).closed = true
            return
        }
        if (canLeave()) visit(link.href, 'push')
    })

    window.addEventListener('pagehide', cancelPending)
    window.addEventListener('popstate', event => {
        const destination = event.state?.posIndex
        if (!Number.isInteger(destination)) return location.reload()
        if (position === destination) return cancelPending()
        if (!canLeave()) {
            history.go(position - destination)
            return
        }
        visit(location.href, 'pop', destination)
    })
}
