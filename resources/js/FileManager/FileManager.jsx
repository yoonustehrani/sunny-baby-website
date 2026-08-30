// Import React FilePond
import { FilePond, registerPlugin } from 'react-filepond';

// Import FilePond styles
import 'filepond/dist/filepond.min.css';
import { useState } from 'react';
import axios from 'axios';

function UploadPond() {
    const customServerConfig = {
        process: (fieldName, file, metadata, load, error, progress, abort) => {
            const formData = new FormData();
            formData.append(fieldName, file, file.name);
            //   console.log(fieldName);
            //   return {
            //     abort: () => {
            //         console.log('abort');

            //     }
            //   };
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
    };

    return (
        <FilePond
            server={customServerConfig}
            allowMultiple={true}
            labelIdle='Drag & Drop or Browse'
            name='file'
        />
    );
}

export default function FileManager()
{
    return (
        <div>
            <h1>Upload Zone</h1>
            <UploadPond />
        </div>
    )
}