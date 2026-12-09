(() => {
  const mobile = window.matchMedia('(max-width: 600px), (hover: none) and (pointer: coarse) and (max-height: 600px)')
  const viewport = window.visualViewport
  const page = document.documentElement
  let scrollPosition = null

  function syncPageScroll() {
    const fullScreenOpen = mobile.matches && document.querySelector('.usc-launcher[open]')
    if (fullScreenOpen) {
      if (!scrollPosition) {
        scrollPosition = { left: window.scrollX, top: window.scrollY }
        page.style.setProperty('--usc-scroll-x', `${-scrollPosition.left}px`)
        page.style.setProperty('--usc-scroll-y', `${-scrollPosition.top}px`)
        page.classList.add('usc-mobile-chat-open')
      }
      if (viewport && viewport.scale === 1) {
        page.style.setProperty('--usc-viewport-height', `${viewport.height}px`)
        page.style.setProperty('--usc-viewport-top', `${viewport.offsetTop}px`)
      } else {
        page.style.removeProperty('--usc-viewport-height')
        page.style.removeProperty('--usc-viewport-top')
      }
    } else {
      unlockPageScroll()
    }
  }

  function unlockPageScroll() {
    if (!scrollPosition) return
    const position = scrollPosition
    scrollPosition = null
    page.classList.remove('usc-mobile-chat-open')
    page.style.removeProperty('--usc-scroll-x')
    page.style.removeProperty('--usc-scroll-y')
    page.style.removeProperty('--usc-viewport-height')
    page.style.removeProperty('--usc-viewport-top')
    window.scrollTo({ ...position, behavior: 'instant' })
  }

  window.addEventListener('pagehide', unlockPageScroll)
  window.addEventListener('pageshow', syncPageScroll)
  viewport?.addEventListener('resize', syncPageScroll)
  viewport?.addEventListener('scroll', syncPageScroll)
  mobile.addEventListener('change', syncPageScroll)

  document.querySelectorAll('.usc-launcher').forEach(launcher => {
    const frame = launcher.querySelector('iframe')
    const summary = launcher.querySelector('summary')
    const key = `site-chatbot:open:${frame.dataset.src}`

    function loadFrame() {
      if (!frame.hasAttribute('src')) frame.src = frame.dataset.src
    }

    function updateFrameLayout() {
      frame.contentDocument?.body?.classList.toggle('usc-fullscreen', mobile.matches)
    }

    function focusMobileChat() {
      if (mobile.matches && launcher.open) {
        frame.contentDocument?.querySelector('#usc-close')?.focus({ preventScroll: true })
      }
    }

    function closeChat() {
      launcher.open = false
      syncPageScroll()
      summary.focus({ preventScroll: true })
    }

    window.addEventListener('message', event => {
      if (event.origin !== location.origin || event.source !== frame.contentWindow) return
      if (event.data === 'site-chatbot:close') closeChat()
      if (event.data === 'site-chatbot:ready') {
        updateFrameLayout()
        launcher.classList.add('usc-frame-ready')
        focusMobileChat()
      }
    })

    mobile.addEventListener('change', updateFrameLayout)
    launcher.addEventListener('toggle', () => {
      if (launcher.open) {
        loadFrame()
        focusMobileChat()
      }
      syncPageScroll()
      try {
        sessionStorage.setItem(key, launcher.open ? '1' : '0')
      } catch {
        // Opening the widget does not depend on storage.
      }
    })

    try {
      if (sessionStorage.getItem(key) === '1') {
        launcher.open = true
        loadFrame()
        syncPageScroll()
      }
    } catch {
      // Leave the widget available to open manually.
    }
  })
})()
