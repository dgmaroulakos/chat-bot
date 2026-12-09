export function connectWordPress(config) {
  async function send(operation, fields = {}) {
    const body = new URLSearchParams({ action: 'usc_request', nonce: config.nonce, operation, ...fields })
    const controller = new AbortController()
    const timeout = setTimeout(() => controller.abort(), 12000)
    try {
      const response = await fetch(config.endpoint, {
        method: 'POST', credentials: 'same-origin', signal: controller.signal, body,
      })
      const result = await response.json()
      if (!response.ok || !result.success) {
        throw new Error(result.data?.message || 'Η υπηρεσία δεν είναι διαθέσιμη. Δοκίμασε ξανά.')
      }
      return result.data
    } finally {
      clearTimeout(timeout)
    }
  }

  const history = document.querySelector('#usc-history')
  const historyStatus = document.querySelector('#usc-history-status')
  const callback = document.querySelector('#usc-callback')

  if (callback) {
    callback.addEventListener('submit', async event => {
      event.preventDefault()
      const phone = document.querySelector('#usc-phone')
      const status = document.querySelector('#usc-callback-status')
      const button = callback.querySelector('button')
      const number = phone.value.replace(/[\s().-]+/g, '')
      const gr = config.phoneMode === 'gr'
      const valid = gr ? /^(?:\+30|0030)?(?:2\d{9}|69\d{8})$/ : /^\+[1-9]\d{6,14}$/
      if (!valid.test(number)) {
        status.textContent = gr
          ? 'Πληκτρολόγησε ελληνικό κινητό ή σταθερό με 10 ψηφία, προαιρετικά με +30.'
          : 'Πληκτρολόγησε τον αριθμό σε διεθνή μορφή, με + και κωδικό χώρας.'
        phone.focus()
        return
      }
      button.disabled = true
      status.textContent = 'Αποστολή…'
      try {
        await send('callback', {
          phone: number,
          consent: document.querySelector('#usc-phone-consent').checked ? '1' : '0',
          website: document.querySelector('#usc-website').value,
        })
        callback.reset()
        status.textContent = 'Το αίτημά σου καταχωρίστηκε για τη γραμματεία.'
      } catch (error) {
        const connectionError = error instanceof SyntaxError || error instanceof TypeError || error.name === 'AbortError'
        status.textContent = connectionError ? 'Η υπηρεσία δεν είναι διαθέσιμη. Δοκίμασε ξανά.' : error.message
      } finally {
        button.disabled = false
      }
    })
  }

  function analytics(operation, fields) {
    if (config.analytics) send(operation, fields).catch(() => {})
  }

  analytics('open')
  return {
    search: (question, category = '') => send('search', { question, category }),
    topic: topic => analytics('topic', { topic }),
    historyEnabled: () => Boolean(history?.checked),
    reset() {
      if (history) history.checked = false
      if (historyStatus) historyStatus.textContent = ''
    },
    record(session, question, answers) {
      if (!history?.checked) return
      send('turn', { consent: '1', session, question, answer: answers.join('\n') })
        .catch(() => { historyStatus.textContent = 'Κάποια μηνύματα δεν αποθηκεύτηκαν στο ιστορικό.' })
    },
  }
}
