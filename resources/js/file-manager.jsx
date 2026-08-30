import { createRoot } from 'react-dom/client';
import FileManager from './FileManager/FileManager';

document.addEventListener('DOMContentLoaded', () => {
    const element = document.getElementById('file-manager-app');

    if (element) {
        const root = createRoot(element);
        root.render(<FileManager />);
    }
});