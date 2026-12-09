const website = 'https://ustudies.gr'
const interest = { text: 'Εκδήλωση ενδιαφέροντος', href: website + '/ekdilwsi-endiaferontos/' }
const contactPage = { text: 'Στοιχεία επικοινωνίας', href: website + '/contact/' }

const branches = [
  { id: 'athens', label: 'Αθήνα', keywords: ['αθην', 'athina', 'athens'], phone: '210 710 1412', email: 'info@ustudies.gr' },
  { id: 'grevena', label: 'Γρεβενά', keywords: ['γρεβεν', 'grevena'], phone: '24620 85129', email: 'grevena@ustudies.gr' },
  { id: 'heraklion', label: 'Ηράκλειο', keywords: ['ηρακλει', 'κρητ', 'iraklio', 'heraklion', 'crete'], phone: '2810 257270', email: 'crete@ustudies.gr' },
]

const branchTopics = branches.map(branch => ({
  id: branch.id,
  label: branch.label,
  keywords: branch.keywords,
  reply: `Μπορείς να επικοινωνήσεις με το παράρτημα στην περιοχή ${branch.label} τηλεφωνικά ή με email.`,
  links: [
    { text: `${branch.label} · ${branch.phone}`, href: `tel:+30${branch.phone.replaceAll(' ', '')}` },
    { text: branch.email, href: `mailto:${branch.email}` },
    contactPage,
  ],
  next: ['contact'],
}))

export const topics = [
  {
    id: 'voucher',
    label: 'Voucher και επιδοτούμενα',
    keywords: ['voucher', 'επιδοτ', 'epidot', 'επίδομα', 'άνεργ', 'δυπα', '18–29', '18-29'],
    reply: 'Στα Γρεβενά μπορείς να δηλώσεις ενδιαφέρον για ενημέρωση σχετικά με το voucher κατάρτισης για ανέργους και εργαζομένους. Υπάρχει επίσης ανακοίνωση για επιδοτούμενο πρόγραμμα για ανέργους 18–29 ετών. Δες την αντίστοιχη σελίδα για την έναρξη των αιτήσεων.',
    links: [
      { text: 'Ενημέρωση για voucher', href: website + '/epidotoumena/nea-voucher-ews-2000-eyro/' },
      { text: 'Πρόγραμμα 18–29', href: website + '/neo-epidotoumeno-programma-18-29/' },
    ],
    next: ['registration', 'contact'],
  },
  {
    id: 'learning',
    label: 'Εξ αποστάσεως κατάρτιση',
    keywords: ['elearning', 'e-learning', 'online', 'αποστασε', 'ασυγχρον', 'τηλεκαταρτισ'],
    reply: 'Στην ενότητα e-learning θα βρεις τα online πιστοποιημένα σεμινάριά μας. Αν ψάχνεις πιστοποίηση Αγγλικών ή Πληροφορικής, επίλεξέ την για να δεις τι περιλαμβάνει.',
    links: [{ text: 'Ενότητα e-learning', href: website + '/aytoxrimatodotoumena/e-learning/' }],
    next: ['english', 'office', 'registration'],
  },
  {
    id: 'certification',
    label: 'Πιστοποιήσεις και ΕΦΕΤ',
    keywords: ['πιστοποι', 'βεβαιωσ', 'εξετασ'],
    reply: 'Μπορούμε να σε βοηθήσουμε με πιστοποίηση Αγγλικών, προετοιμασία για πιστοποίηση Πληροφορικής ή κατάρτιση στην υγιεινή και ασφάλεια τροφίμων. Ποιο σε ενδιαφέρει;',
    links: [],
    next: ['english', 'office', 'efet'],
  },
  {
    id: 'english',
    label: 'Πιστοποίηση Αγγλικών',
    keywords: ['αγγλικ', 'agglika', 'ocn', 'b2', 'c2'],
    reply: 'Η πιστοποίηση Αγγλικών γίνεται μέσω του OCN London. Παρέχουμε εξ αποστάσεως προετοιμασία και εκπαιδευτικό υλικό. Για τα επίπεδα Β2 και C2 και τις λεπτομέρειες της εξέτασης, μπορείς να δηλώσεις ενδιαφέρον ώστε να επικοινωνήσει μαζί σου σύμβουλος σπουδών.',
    links: [{ text: 'Πιστοποίηση Αγγλικών', href: website + '/aytoxrimatodotoumena/pistopoiisi-agglikis-glwssas/' }, interest],
    next: ['certification', 'contact'],
  },
  {
    id: 'office',
    label: 'Πιστοποίηση Πληροφορικής',
    keywords: ['πληροφορικ', 'pliroforik', 'office', 'υπολογιστ', 'word', 'excel'],
    reply: 'Για την πιστοποίηση Πληροφορικής MS Office παρέχουμε ασύγχρονη εξ αποστάσεως προετοιμασία. Έχεις πρόσβαση σε οργανωμένο εκπαιδευτικό υλικό και μελετάς στον δικό σου ρυθμό πριν από τις εξετάσεις πιστοποίησης.',
    links: [{ text: 'Εκπαίδευση και πιστοποίηση MS Office', href: website + '/aytoxrimatodotoumena/pistopoiisi-plifororikis-ms-office/' }, interest],
    next: ['certification', 'contact'],
  },
  {
    id: 'efet',
    label: 'Κατάρτιση ΕΦΕΤ',
    keywords: ['εφετ', 'efet', 'τροφίμ', 'υγιειν'],
    reply: 'Η κατάρτιση στην υγιεινή και ασφάλεια τροφίμων απευθύνεται σε όσους χειρίζονται τρόφιμα, όπως εργαζομένους σε εστίαση, ξενοδοχεία, λιανεμπόριο ή παραγωγή. Μπορείς να δηλώσεις ενδιαφέρον και για την ομάδα της επιχείρησής σου.',
    links: [{ text: 'Κατάρτιση στη διαχείριση τροφίμων', href: website + '/efet/' }, interest],
    next: ['certification', 'contact'],
  },
  {
    id: 'registration',
    label: 'Εκδήλωση ενδιαφέροντος',
    keywords: ['εγγραφ', 'αιτησ', 'ενδιαφερ', 'κοστ', 'τιμ', 'πληρωμ', 'διδάκτρ', 'προθεσμ', 'δικαιολογητ', 'aitisi', 'eggraf', 'kostos', 'timi'],
    reply: 'Στη φόρμα εκδήλωσης ενδιαφέροντος επίλεξε το πρόγραμμα που σε ενδιαφέρει. Για επιβεβαίωση κόστους, προθεσμιών ή δικαιολογητικών, επικοινώνησε μαζί μας.',
    links: [interest, contactPage],
    next: ['voucher', 'learning', 'contact'],
  },
  {
    id: 'contact',
    label: 'Επικοινωνία με γραμματεία',
    keywords: ['επικοινων', 'γραμματει', 'τηλεφων', 'διευθυνσ', 'email', 'ανθρωπ', 'tilefon', 'epikoinon', 'grammatei'],
    reply: 'Μπορείς να μας καλέσεις στο παράρτημα που σε εξυπηρετεί ή να μας στείλεις email. Στη σελίδα επικοινωνίας θα βρεις και τις διευθύνσεις μας.',
    links: [
      ...branchTopics.map(branch => branch.links[0]),
      { text: 'info@ustudies.gr', href: 'mailto:info@ustudies.gr' },
      contactPage,
    ],
    next: branchTopics.map(branch => branch.id),
  },
  ...branchTopics,
]

function normalize(text) {
  return text.toLocaleLowerCase('el').normalize('NFD')
    .replace(/\p{M}/gu, '').replaceAll('ς', 'σ')
}

export function matchTopics(message) {
  const words = normalize(message).match(/[\p{L}\p{N}]+(?:[-–][\p{L}\p{N}]+)*/gu) ?? []
  const matches = topics.filter(({ keywords }) =>
    keywords.some(keyword => words.some(word => word.startsWith(normalize(keyword))))
  )
  const branchMatches = matches.filter(topic => branchTopics.includes(topic))
  if (branchMatches.length && matches.every(topic => topic.id === 'contact' || branchTopics.includes(topic))) {
    return branchMatches
  }
  const specific = ['english', 'office', 'efet']
  return matches.some(topic => specific.includes(topic.id))
    ? matches.filter(topic => topic.id !== 'certification')
    : matches
}
