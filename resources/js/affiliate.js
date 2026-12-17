import Swal from 'sweetalert2/dist/sweetalert2.all.min.js'
// import axios from 'axios';
window.Swal = Swal;

document.addEventListener('livewire:initialized', () => {
  Livewire.on('alert', (params) => {
    Swal.fire({
      confirmButtonText: "فهمیدم",
      cancelButtonText: "لغو",  
      target: '#main',
      theme: 'auto',
      customClass: {
        container: 'sticky!',
      },
      ...params
    }).then(function(result) {
      if (result.isConfirmed) {
        if (params.livewire?.confirmed) {
          let confirmed = params.livewire.confirmed;
          applyLivewireAction(confirmed)
        }
      } else if (result.dismiss === Swal.DismissReason.cancel) {
        if (params.livewire?.cancelled) {
          let cancelled = params.livewire.cancelled;
          applyLivewireAction(cancelled)
        }
      }
    });
  })
})

// document.addEventListener('livewire:initialized', () => {
//   Livewire.on('alert', ({type, message}) => {
//     Swal.fire({
//       confirmButtonText: "فهمیدم",
//       cancelButtonText: "لغو",  
//       ...params
//     });
//   })
// })