import React, {useState, useEffect, useCallback} from 'react';
import {withRouter} from 'react-router-dom';
import {
  Card, FormLayout,
  Select,
} from "@shopify/polaris";
import {showMessage} from "../../utils";
import UploadFile from "../../components/UploadFile";

function Subscribers({api}) {
  const [bannerType, handleBannerType] = useState('');
  const [files, setFiles] = useState([]);
  const [uploadMessage, handleUploadMessage] = useState('');
  const [isLoaderActive, showLoader] = useState({upload: false, sync: false});
  const [stores, setStores] = useState([]);
  const [selectedStore, setSelectedStore] = useState('');
  const [subscriptionAction, setSubscriptionAction] = useState('add');

  useEffect(() => {
    fetchStores();
  }, []);

  const uploadFile = () => {
    const formData = new FormData();
    if (files) {
      formData.append('subscribers', files[0]);
      formData.append('storeId', selectedStore);
      formData.append('action', subscriptionAction);
    }
    showLoader({upload: true, sync: false});

    api.post(`/api/customers/subscribers`, formData, (err, res) => {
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

  const fetchStores = () => {
    api.get('/api/stores/list', (err, res) => {
      if (!err) {
        let stores = [];
        res.map((item) => {
          stores.push({
            label: item.name,
            value: item.id.toString()
          });
        });
        setStores(stores);
        if (stores.length) {
          setSelectedStore(stores[0].value);
        }
      } else {
        showMessage('Error', 'Getting stores failed', 'error');
      }
    });
  };

  const handleSelectChange = useCallback((store) => {
    setSelectedStore(store);
  }, []);

  const handleSubscriptionActionChange = useCallback((action) => {
    setSubscriptionAction(action);
  }, []);

  const subscriptionActions = [
    {label: 'Add subscribers', value: 'add'},
    {label: 'Bulk unsubscribe', value: 'unsubscribe'},
  ];

  return (
    <div className="subscribers__management">
      <Card>
        <Card.Section>
          <FormLayout>
            <FormLayout.Group>
              <Select
                options={stores}
                onChange={handleSelectChange}
                value={selectedStore}
                label="Select Store"
              />
              <Select
                options={subscriptionActions}
                onChange={handleSubscriptionActionChange}
                value={subscriptionAction}
                label="Subscription actions"
              />
            </FormLayout.Group>
          </FormLayout>
        </Card.Section>
        <Card.Section>
          <div className="upload-file">
            <UploadFile
              title="Upload a file with customers emails. Emails should be in the first column."
              files={files}
              setFiles={setFiles}
              onUpload={uploadFile}
              uploadMessage={uploadMessage}
              bannerType={bannerType}
              handleUploadMessage={handleUploadMessage}
              loader={isLoaderActive.upload}
            />
          </div>
        </Card.Section>
      </Card>
    </div>
  );
}

export default withRouter(Subscribers);