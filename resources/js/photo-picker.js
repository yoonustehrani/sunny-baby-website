import axios from "axios";
import * as FilePond from 'filepond';
import 'filepond/dist/filepond.min.css';

document.addEventListener('alpine:init', () => {
    Alpine.data('photoPicker', ({ statePath, isMultiple }) => ({
        state: isMultiple ? [] : null,
        isOpen: false,
        photos: [],
        search: '',
        sortBy: 'created_at',
        sortOrder: 'desc',
        pondInstance: null,

        // NEW: Secondary Modal State properties
        isMetaOpen: false,
        activePhoto: null,
        metaAlt: '',
        metaTitle: '',

        init() {
            this.state = this.$wire.$entangle(statePath);
            this.fetchPhotos();
        },

        // Triggered when an image card is selected from the grid
        selectPhoto(photo) {
            this.activePhoto = photo;
            
            // Pre-fill fields if editing an already selected item (useful for multiple mode toggles)
            let existing = null;
            if (isMultiple && Array.isArray(this.state)) {
                existing = this.state.find(item => item.image?.id === photo.id);
            } else if (this.state && this.state.image?.id === photo.id) {
                existing = this.state;
            }

            this.metaAlt = existing ? existing.alt : (photo.alt || '');
            this.metaTitle = existing ? existing.title : (photo.title || '');
            
            // Open the secondary text inputs modal overlay
            this.isMetaOpen = true;
        },

        // Saves the compiled inputs record directly into the field state pipeline
        saveMetaData() {
            const payload = {
                image: this.activePhoto,
                alt: this.metaAlt || null,
                title: this.metaTitle || null
            };

            if (isMultiple) {
                this.state = Array.isArray(this.state) ? this.state : [];
                // Remove if existing instance exists to avoid duplicates, then push fresh payload
                this.state = this.state.filter(item => item.image.id !== this.activePhoto.id);
                this.state.push(payload);
            } else {
                this.state = payload;
                this.isOpen = false; // Close main picker modal if in single mode selection
            }

            this.isMetaOpen = false;
            this.activePhoto = null;
        },

        // Modified selection check helper to accommodate the new structured payload wrapper
        isSelected(id) {
            if (isMultiple && Array.isArray(this.state)) {
                return this.state.some(item => item.image?.id === id);
            }
            return this.state?.image?.id === id;
        },

        toggleSortOrder() {
            this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
            this.fetchPhotos();
        },

        
        async fetchPhotos() {
            try {
                let response = await axios.get(window.location.origin + '/api/files', {
                    params: { 
                        search: this.search,
                        sort_by: this.sortBy,
                        sort: this.sortOrder
                    }
                });
                // `/api/photos?search=${encodeURIComponent(this.search)}`
                // let response = await fetch();
                let {data} = response.data;
                // console.log(data);
                
                this.photos = data;
            } catch (error) {
                console.error("Failed fetching photos:", error);
            }
        },

        initFilePond(element) {
            const inputElement = element.querySelector('input');
            this.pondInstance = FilePond.create(inputElement, {
                allowMultiple: true,
                maxFiles: 10,
                credits: false,
                server: {
                    process: (fieldName, file, metadata, load, error, progress, abort) => {
                        const formData = new FormData();
                        formData.append(fieldName, file, file.name);
                        // Create cancel token source
                        const source = axios.CancelToken.source();

                        // Upload with axios
                        axios.post('http://localhost/api/files', formData, {
                            // headers: {
                            //     'Content-Type': 'multipart/form-data',
                            //     'Authorization': 'Bearer your-token'
                            // },
                            onUploadProgress: (progressEvent) => {
                                // Report progress back to FilePond UI
                                const percentCompleted = Math.round(
                                    (progressEvent.loaded * 100) / progressEvent.total
                                );
                                progress(true, progressEvent.loaded, progressEvent.total);
                            },
                            cancelToken: source.token
                        })
                            .then((response) => {
                                // Pass the server response to FilePond
                                load(response.data.fileId || response.data);
                                this.photos.unshift(response.data)
                            })
                            .catch((err) => {
                                if (axios.isCancel(err)) {
                                    abort();
                                } else {
                                    error(err.response?.data?.message || 'Upload failed');
                                }
                            });

                        // Return abort handler
                        return {
                            abort: () => {
                                source.cancel('Upload cancelled by user');
                            }
                        };
                    }
                }
            });
        }
    }));
});



// document.addEventListener('alpine:init', () => {
//     Alpine.data('photoPicker', ({ statePath, isMultiple }) => ({
//         state: null,
//         isOpen: false,
//         photos: [],
//         search: '',
//         pondInstance: null,
//         sortBy: 'created_at',
//         sortOrder: 'desc',

//         toggleSortOrder() {
//             this.sortOrder = this.sortOrder === 'asc' ? 'desc' : 'asc';
//             this.fetchPhotos();
//         },

//         init() {
//             this.state = this.$wire.$entangle(statePath);
//             this.fetchPhotos();
//         },

        // async fetchPhotos() {
        //     try {
        //         let response = await axios.get(window.location.origin + '/api/files', {
        //             params: { 
        //                 search: this.search,
        //                 sort_by: this.sortBy,
        //                 sort: this.sortOrder
        //             }
        //         });
        //         // `/api/photos?search=${encodeURIComponent(this.search)}`
        //         // let response = await fetch();
        //         let {data} = response.data;
        //         // console.log(data);
                
        //         this.photos = data;
        //     } catch (error) {
        //         console.error("Failed fetching photos:", error);
        //     }
        // },

//         isSelected(id) {
//             return Array.isArray(this.state) ? this.state.includes(id) : this.state == id
//         },

//         selectPhoto(id) {
//             if (isMultiple) {
//                 this.state = this.state || [];
//                 if (this.state.includes(id)) {
//                     this.state = this.state.filter(i => i !== id);
//                 } else {
//                     this.state.push(id);
//                 }
//             } else {
//                 this.state = this.isSelected(id) ? null : id;
//                 this.isOpen = false;
//             }
//         },

//         initFilePond(element) {
//             const inputElement = element.querySelector('input');
            
//             this.pondInstance = FilePond.create(inputElement, {
//                 allowMultiple: true,
//                 maxFiles: 10,
//                 credits: false,
//                 server: {
//                     process: processUpload
//                 }
//             });
//         },

//     }));
// });