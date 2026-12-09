import { matchTopics, topics } from './topics.js'

const config = document.querySelector('#usc-config')
const wordpress = config
  ? (await import('../wordpress.js')).connectWordPress(JSON.parse(config.textContent))
  : null

const messages = document.querySelector('#messages')
const options = document.querySelector('#options')
const input = document.querySelector('#message')
const topicsById = new Map(topics.map(topic => [topic.id, topic]))
const contact = topicsById.get('contact')
const allTopics = ['voucher', 'learning', 'certification', 'registration', 'contact']
const menu = (wordpress?.topics ?? allTopics)
  .map(id => topicsById.get(id))

const programIds = new Set(['voucher', 'learning', 'english', 'office', 'efet'])
let activeProgram = null
let session = null
let activeTurn = null
let generation = 0

function beginTurn(question) {
  generation += 1
  activeTurn = { question, answers: [], save: wordpress?.historyEnabled() }
  addMessage(question, 'user')
}

function finishTurn() {
  if (activeTurn.save && session && activeTurn.answers.length) {
    wordpress.record(session, activeTurn.question, activeTurn.answers)
  }
  activeTurn = null
}

function addMessage(content, sender = 'bot', links = []) {
  if (sender === 'bot') activeTurn?.answers.push(content)
  const message = document.createElement('p')
  message.className = sender
  const label = document.createElement('span')
  label.className = 'sender'
  label.textContent = sender === 'bot' ? 'Βοηθός U Studies' : 'Εσύ'
  message.append(label, document.createTextNode(content))
  for (const { href, text } of links) {
    const link = document.createElement('a')
    link.href = href
    link.textContent = text
    if (href.startsWith('https://')) {
      link.target = '_blank'
      link.rel = 'noopener noreferrer'
    }
    message.append(link)
  }
  messages.append(message)
  messages.scrollTop = messages.scrollHeight
}

function showOptions(choices) {
  const buttons = choices.map(topic => {
    const button = document.createElement('button')
    button.type = 'button'
    button.textContent = topic.label
    button.addEventListener('click', () => {
      beginTurn(topic.label)
      wordpress?.topic(topic.id)
      reply(topic)
      finishTurn()
      input.focus()
    })
    return button
  })
  if (choices !== menu) {
    const back = document.createElement('button')
    back.type = 'button'
    back.textContent = 'Όλες οι υπηρεσίες'
    back.addEventListener('click', () => {
      activeProgram = null
      generation += 1
      activeTurn = null
      showOptions(allTopics.map(id => topicsById.get(id)))
      options.firstElementChild?.focus()
    })
    buttons.push(back)
  }
  options.replaceChildren(...buttons)
}

function reply(topic) {
  if (programIds.has(topic.id)) activeProgram = topic
  if (topic.id === 'certification') activeProgram = null
  if (topic.id === 'registration' && activeProgram) {
    addMessage(
      `Για «${activeProgram.label}», έλεγξε πρώτα τη σελίδα της υπηρεσίας. Μπορείς να δηλώσεις ενδιαφέρον ή να ρωτήσεις τη γραμματεία για κόστος, προθεσμίες και δικαιολογητικά.`,
      'bot',
      [...new Map([...activeProgram.links, ...topic.links].map(link => [link.href, link])).values()]
    )
  } else {
    addMessage(topic.reply, 'bot', topic.links)
  }
  showOptions(topic.next.map(id => topicsById.get(id)))
}

function reset() {
  activeProgram = null
  activeTurn = null
  generation += 1
  session = wordpress && typeof globalThis.crypto?.randomUUID === 'function' ? globalThis.crypto.randomUUID() : null
  wordpress?.reset()
  messages.replaceChildren()
  input.value = ''
  addMessage('Καλώς ήρθες στο U Studies! Πες μου τι ψάχνεις ή διάλεξε μια υπηρεσία μας.')
  showOptions(menu)
}

document.querySelector('#chat-form, form').addEventListener('submit', async event => {
  event.preventDefault()
  const message = input.value.trim()
  if (!message) return

  input.value = ''
  input.focus()
  beginTurn(message)
  const matches = matchTopics(message)
  const programs = matches.filter(topic => programIds.has(topic.id))
  const registration = matches.find(topic => topic.id === 'registration')
  if (programs.length === 1 && matches.length === 2 && registration) {
    activeProgram = programs[0]
    reply(registration)
  } else if (matches.length === 1) {
    reply(matches[0])
  } else if (matches.length > 1) {
    if (programs.length) activeProgram = programs.length === 1 ? programs[0] : null
    for (const topic of matches) addMessage(topic.reply, 'bot', topic.links)
    showOptions(menu)
  } else {
    const request = generation
    const results = wordpress ? await wordpress.search(message) : []
    if (request !== generation) return
    if (results.length) {
      const excerpt = results[0].excerpt
      addMessage(excerpt ? `Από τη σελίδα «${results[0].text}»: ${excerpt}` : 'Βρήκα σχετικές σελίδες στο site μας.', 'bot', results)
    } else {
      addMessage('Ποια υπηρεσία μας σε ενδιαφέρει; Μπορείς να επιλέξεις παρακάτω ή να μιλήσεις με τη γραμματεία μας.')
    }
    showOptions(menu)
  }
  finishTurn()
})

document.querySelector('#reset').addEventListener('click', () => {
  reset()
  input.focus()
})

document.querySelector('#contact').addEventListener('click', () => {
  beginTurn(contact.label)
  wordpress?.topic(contact.id)
  reply(contact)
  finishTurn()
})

reset()
