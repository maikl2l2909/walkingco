import React, {useState} from 'react';
import {withRouter} from 'react-router-dom';
import UploadFile from "../../components/UploadFile";
import SyncWidget from "./SyncWidget";

function InventorySync({api}) {
  const [syncStatus, handleStatus] = useState(false);
  const [bannerType, handleBannerType] = useState('');
  const [dropshipBanner, handleDropshipBanner] = useState('');
  const [message, handleMessage] = useState('');
  const [files, setFiles] = useState([]);
  const [dropshipFile, setDropshipFile] = useState([]);
  const [uploadMessage, handleUploadMessage] = useState('');
  const [dropshipMessage, handleDropshipMessage] = useState('');
  const [isLoaderActive, showLoader] = useState({upload: false, sync: false});

  const inventoriesSync = () => {
    const data = {
      startSync: true
    };
    showLoader({upload: false, sync: true});

    api.post(`/api/inventory-sync/start`, data, (err, res) => {
      if (!err) {
        if (res.hasOwnProperty('syncStarted') && res.syncStarted) {
          handleStatus(true);
          handleBannerType('success');
          handleMessage(res.status);
        }
      } else {
          handleStatus(true);
          handleBannerType('critical');
          handleMessage(err.status);
      }

      showLoader({upload: false, sync: false});
    });
  };

  const uploadFile = () => {
    const formData = new FormData();
    if (files) {
      formData.append('product_table', files[0])
    }
    showLoader({upload: true, sync: false});

    api.post(`/api/inventory-sync/upload`, formData, (err, res) => {
      setFiles([]);
      if (!err) {
        handleUploadMessage(res.message);
        handleBannerType('success');
      } else {
        handleUploadMessage(err.message);
        handleBannerType('critical');
      }

      showLoader({upload: false, sync: false});
    });
  };

  const uploadDropshipFile = () => {
    const formData = new FormData();
    if (dropshipFile) {
      formData.append('dropship_inv', dropshipFile[0])
    }
    showLoader({upload: true, sync: false});

    api.post(`/api/dropship-inventory-sync/upload`, formData, (err, res) => {
      setDropshipFile([]);
      if (!err) {
        handleDropshipMessage(res.message);
        handleDropshipBanner('success');
      } else {
        handleDropshipMessage(err.message || err.exception);
        handleDropshipBanner('critical');
      }

      showLoader({upload: false, sync: false});
    });
  };

  return (
    <React.Fragment>
      <div className="inventory-sync">
        <div className="upload-file">
          <UploadFile
            title="Upload file for primary wharehouse (product_table.csv)"
            files={files}
            setFiles={setFiles}
            onUpload={uploadFile}
            uploadMessage={uploadMessage}
            bannerType={bannerType}
            handleUploadMessage={handleUploadMessage}
            loader={isLoaderActive.upload}
          />
        </div>
        <div className="upload-file">
          <UploadFile
            title="Upload dropship inventory file and trigger Shopify and Shiphero inventory push"
            files={dropshipFile}
            setFiles={setDropshipFile}
            onUpload={uploadDropshipFile}
            uploadMessage={dropshipMessage}
            bannerType={dropshipBanner}
            handleUploadMessage={handleDropshipMessage}
            loader={isLoaderActive.upload}
          />
        </div>
        <div className="sync-widget">
          <SyncWidget
            title="Start inventory sync now"
            startSync={inventoriesSync}
            syncStatus={syncStatus}
            message={message}
            handleMessage={handleStatus}
            bannerType={bannerType}
            loader={isLoaderActive.sync}
          />
        </div>
      </div>
    </React.Fragment>
  );
}

export default withRouter(InventorySync);