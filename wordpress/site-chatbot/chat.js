import { connectWordPress } from './wordpress.js'

const settings = JSON.parse(document.querySelector('#usc-config').textContent)
const wordpress = connectWordPress(settings)
const messages = document.querySelector('#messages')
const options = document.querySelector('#options')
const form = document.querySelector('#chat-form')
const input = document.querySelector('#message')
const submit = form.querySelector('button')
let session
let generation = 0

function addMessage(text, role, links = []) {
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
    link.target = '_blank'
    link.rel = 'noopener noreferrer'
    message.append(link)
  }
  messages.append(message)
  messages.scrollTop = messages.scrollHeight
}

async function ask(question, category = null) {
  const request = ++generation
  const save = wordpress.historyEnabled()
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
  messages.replaceChildren()
  input.value = ''
  addMessage(`Καλώς ήρθες στο ${settings.site}. Τι ψάχνεις;`, 'bot')
}

document.querySelector('#reset').addEventListener('click', () => {
  reset()
  input.focus()
})
reset()
