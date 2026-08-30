document.addEventListener('livewire:initialized', () => {
  Livewire.on('alert', ({type, message}) => {
    Swal.fire({
      confirmButtonText: "فهمیدم",
      cancelButtonText: "لغو",  
      ...params
    });
  })
})