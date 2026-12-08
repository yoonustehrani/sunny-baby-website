import axios from "axios";
import * as FilePond from 'filepond';
import 'filepond/dist/filepond.min.css';

document.addEventListener('alpine:init', () => {
    Alpine.data('photoPicker', ({ statePath, isMultiple }) => ({
        state: statePath,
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
        nextPageParams: '?paginate=12&type=image&page=1',

        init() {
            if (!this.state) {
                this.state = isMultiple ? [] : null;
            }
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

        removeState(fileId) {
            if (Array.isArray(this.state)) {
                this.state = this.state.filter(s => s.image.id !== fileId)
            } else if (this.state && this.state.image?.id === fileId) {
                this.state = null
            }
            this.isMetaOpen = false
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
            this.reset();
            this.fetchPhotos();
        },

        
        async fetchPhotos() {
            if (this.nextPageParams) {
                try {
                    let response = await axios.get(window.location.origin + '/api/files' + this.nextPageParams, {
                        params: { 
                            search: this.search,
                            sort_by: this.sortBy,
                            sort: this.sortOrder
                        }
                    });
                    // `/api/photos?search=${encodeURIComponent(this.search)}`
                    // let response = await fetch();
                    let {data, ...pagination} = response.data;

                    this.nextPageParams = pagination.next_page_url ? new URL(pagination.next_page_url).search : null
                    
                    this.photos.push(...data);
                } catch (error) {
                    console.error("Failed fetching photos:", error);
                }
            }
        },

        reset() {
            this.nextPageParams = '?paginate=12&type=image&page=1';
            this.photos = [];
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
                        axios.post(window.location.origin + '/api/files', formData, {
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