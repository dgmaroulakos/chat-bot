document.querySelectorAll('.usc-launcher').forEach(launcher => {
  const frame = launcher.querySelector('iframe')
  launcher.addEventListener('toggle', () => {
    if (launcher.open && !frame.hasAttribute('src')) frame.src = frame.dataset.src
  })
})
