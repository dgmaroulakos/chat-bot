import { connectWordPress } from './wordpress.js'

const settings = JSON.parse(document.querySelector('#usc-config').textContent)
const wordpress = connectWordPress(settings)
const messages = document.querySelector('#messages')
const options = document.querySelector('#options')
const form = document.querySelector('#chat-form')
const input = document.querySelector('#message')
const submit = form.querySelector('button')
const transcriptKey = `site-chatbot:transcript:${settings.endpoint}`
const consent = document.querySelector('#usc-history')
const suggestions = document.querySelector('#usc-question-suggestions')
let session
let transcript = []
let generation = 0
let suggestionsHidden = false

function showSuggestions(show) {
  suggestionsHidden = !show
  if (suggestions) suggestions.hidden = suggestionsHidden
}

function saveTranscript() {
  try {
    sessionStorage.setItem(transcriptKey, JSON.stringify({
      session,
      transcript: transcript.slice(-100),
      consent: Boolean(consent?.checked),
      suggestionsHidden,
    }))
  } catch {
    // The widget still works when browser storage is disabled.
  }
}

function renderMessage({text, role, links}) {
  const message = document.createElement('p')
  message.className = role
  const label = document.createElement('span')
  label.className = 'sender'
  label.textContent = role === 'bot' ? settings.name : 'Εσύ'
  message.append(label, document.createTextNode(text))
  for (const result of links) {
    const url = new URL(result.href, location.href)
    if (!['https:', 'http:'].includes(url.protocol)) continue
    const link = document.createElement('a')
    link.href = url.href
    link.textContent = result.text
    link.target = '_top'
    message.append(link)
  }
  messages.append(message)
  messages.scrollTop = messages.scrollHeight
}

function addMessage(text, role, links = []) {
  const message = { text, role, links }
  transcript.push(message)
  renderMessage(message)
  if (transcript.length > 100) {
    transcript.shift()
    messages.firstElementChild?.remove()
  }
  saveTranscript()
}

async function ask(question, category = null) {
  const request = ++generation
  const save = wordpress.historyEnabled()
  showSuggestions(false)
  addMessage(question, 'user')
  const results = await wordpress.search(category ? '' : question, category?.id)
  if (request !== generation) return
  const excerpt = results[0]?.excerpt
  const response = results.length
    ? (excerpt ? excerpt + ' Δες περισσότερα στους σχετικούς συνδέσμους.' : 'Βρήκα αυτές τις σχετικές δημοσιεύσεις.')
    : 'Δεν βρήκα σχετική δημοσίευση. Δοκίμασε άλλη διατύπωση ή διάλεξε κατηγορία.'
  addMessage(response, 'bot', results)
  if (save && session) wordpress.record(session, question, [response])
}

for (const category of settings.topics) {
  const button = document.createElement('button')
  button.type = 'button'
  button.textContent = category.text
  button.addEventListener('click', async () => {
    wordpress.topic(category.id)
    await ask(category.text, category)
  })
  options.append(button)
}

const questions = document.querySelector('#usc-questions-list')
if (questions) {
  for (const question of settings.questions ?? []) {
    const button = document.createElement('button')
    button.type = 'button'
    button.textContent = question
    button.addEventListener('click', () => {
      input.focus()
      return ask(question)
    })
    questions.append(button)
  }
}

input.addEventListener('input', () => {
  if (!suggestions || suggestionsHidden || !input.value.trim()) return
  showSuggestions(false)
  saveTranscript()
})

form.addEventListener('submit', async event => {
  event.preventDefault()
  const question = input.value.trim()
  if (!question) return
  input.value = ''
  submit.disabled = true
  try {
    await ask(question)
  } finally {
    submit.disabled = false
  }
})

function reset() {
  generation += 1
  session = globalThis.crypto?.randomUUID?.()
  wordpress.reset()
  transcript = []
  showSuggestions(true)
  messages.replaceChildren()
  input.value = ''
  addMessage(`Καλώς ήρθες στο ${settings.site}. Τι ψάχνεις;`, 'bot')
}

document.querySelector('#reset').addEventListener('click', () => {
  reset()
  input.focus()
})
consent?.addEventListener('change', saveTranscript)

function restore() {
  try {
    const saved = JSON.parse(sessionStorage.getItem(transcriptKey))
    if (Array.isArray(saved?.transcript) && saved.transcript.length) {
      session = saved.session
      transcript = saved.transcript.slice(-100)
      showSuggestions(!saved.suggestionsHidden && !transcript.some(message => message.role === 'user'))
      if (consent) consent.checked = saved.consent === true
      for (const message of transcript) renderMessage(message)
      return
    }
  } catch {
    // Reset below also clears any partially restored messages.
  }
  reset()
}

restore()
