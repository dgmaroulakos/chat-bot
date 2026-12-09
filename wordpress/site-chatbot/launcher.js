document.querySelectorAll('.usc-launcher').forEach(launcher => {
  const frame = launcher.querySelector('iframe')
  const key = `site-chatbot:open:${frame.dataset.src}`

  function loadFrame() {
    if (!frame.hasAttribute('src')) frame.src = frame.dataset.src
  }

  window.addEventListener('message', event => {
    if (event.origin !== location.origin || event.source !== frame.contentWindow || event.data !== 'site-chatbot:close') return
    launcher.open = false
    launcher.querySelector('summary').focus()
  })

  launcher.addEventListener('toggle', () => {
    if (launcher.open) loadFrame()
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
    }
  } catch {
    // Leave the widget available to open manually.
  }
})
