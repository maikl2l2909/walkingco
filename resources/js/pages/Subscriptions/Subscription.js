import React, {useState, useCallback, useEffect, useMemo} from 'react';
import PropTypes from 'prop-types';
import {
  ViewMajorMonotone
} from '@shopify/polaris-icons';
import {withRouter} from "react-router-dom";
import SubscriptionBuilder from "./components/SubscriptionBuilder";
import {showMessage} from '../../utils';
import {Button, ButtonGroup, TextField, TextStyle, Card, Spinner, Icon} from "@shopify/polaris";
import Description from "../Collections/components/Builder/Description";
import UploadFile from "../../components/UploadFile";
import CuratedProducts from "./components/CuratedProducts";
import SystemSelection from "./components/SystemSelection";

function Subscription ({api, match}) {
  const [subscription, setSubscription] = useState({
    id: null,
    shopify_variant_id: null,
    shopify_product_id: null,
    store_id: null,
    title: '',
    product_title: '',
    description: '',
    price: 0.00,
    recurring_interval: 'monthly',
    recurrence_type: 'anniversary',
    fixed_date: null,
    active: false,
    program_type: 'curated_products',
    selection_method: 'random',
    collection_id: null,
    collection_title: null,
    images: [],
    curated_products: []
  });

  const [curatedProductsData, setCuratedProductsData] = useState([]);
  const [loading, setLoading] = useState(false);
  const [stores, setStores] = useState([]);
  const [files, setFiles] = useState([]);
  const [uploadMessage, handleUploadMessage] = useState('');
  const [bannerType, handleBannerType] = useState('');
  const [showMainLoader, setShowMainLoader] = useState(false);

  const fetchSubscription = (id) => {
    api.get(`/api/subscriptions/${id}`, (err, result) => {
      if (!err) {
        setSubscription(prevState => {
          return Object.assign({}, prevState, {...result, active: result.active ? 1 : 0});
        });

        if(result.curated_products.length) {
          let products = [];
          result.curated_products.forEach((cls) => {
            products.push({
              product_id: null,
              name: null,
              clsvenstyclr: cls,
              image: '',
              data: {
                originalPrice: 0,
                currentPrice: 0
              }
            });
          });
          setCuratedProductsData(products);
        }
      } else {
        showMessage('Error', 'Subscription was not found', 'error');
      }
    });
  };

  const fetchStores = () => {
    api.get('/api/stores-enabled', (err, res) => {
      if (!err) {
        setStores(res);
      } else {
        showMessage('Error', 'Enabled stores not found', 'error', 10000);
      }
    })
  };

  useEffect(() => {
    if (match.params.id) {
      fetchSubscription(match.params.id);
    }
    fetchStores();
  }, []);

  useEffect(() => {
    if(subscription.images.length === 8) {
      showMessage('Error', 'Maximum number of images uploaded', 'error', 10000);
      return false;
    }
    if(files.length > 0) {
      setLoading(true);
      const formData = new FormData();
      formData.append('image', files[0]);
      formData.append('id', match.params.id);

      api.post(`/api/subscriptions/save-image`, formData, (err, res) => {
        setFiles([]);
        if (!err) {
          let imagesCopy = [...subscription.images];
          imagesCopy.push(res.imgUrl);
          setSubscription({...subscription, images: imagesCopy});
          handleUploadMessage(res.message);
          handleBannerType('success');
        } else {
          handleUploadMessage(err.message);
          handleBannerType('critical');
        }
        setTimeout(() => {
          handleUploadMessage(null);
        }, 2000);
        setLoading(false);
      });
    }
  },[files]);

  const deleteImage = (url) => {
    setLoading(true);
    api.post(`/api/subscriptions/delete-image`, {url}, (err, res) => {
      if (!err) {
        let imagesCopy = subscription.images.filter((imageUrl) => {
          return url !== imageUrl;
        });
        setSubscription({...subscription, images: imagesCopy});
        handleUploadMessage(res.message);
        handleBannerType('success');
      } else {
        handleUploadMessage(err.message);
        handleBannerType('critical');
      }
      setLoading(false);
    });
  };

  const onChange = useCallback((value, field) => {
    setSubscription(prevState => {
      return {...prevState, [field]: value}
    });
  }, [subscription]);

  const onChangeBoolean = useCallback((value, field) => {
    setSubscription(prevState => ({...prevState, [field]: value === 'true'}));
  }, [subscription.active]);

  const onDescriptionChange = useCallback((value) => {
    setSubscription(prevState => ({...prevState, description: value}));
  }, [subscription.description]);

  const subscriptionImages = useMemo(() => {
    let renderedElements = [];

    if(subscription.images.length > 0) {
      renderedElements = subscription.images.map((image) => {
        return (
          <div className="image">
            <div className="product-image-hover">
              <img src={image} alt="image" />
            </div>
            <div className="bg-img-hover">
              <span className="remove-image" onClick={() => deleteImage(image)}>✖</span>
            </div>
          </div>);
      });
    }

    return renderedElements;
  }, [subscription.images]);

  const saveSubscription = useCallback(() => {
    if(subscription.recurrence_type === 'fixed_renewal' && (+subscription.fixed_date < 1 || +subscription.fixed_date> 31)) {
      showMessage('Error', 'Enter the correct recurring interval count value', 'error', 20000);
      return false;
    }
    if(!subscription.title || !subscription.product_title) {
      showMessage('Error', 'Enter a title', 'error', 20000);
      return false;
    }
    if(!subscription.description) {
        showMessage('Error', 'Enter a description', 'error', 20000);
        return false;
    }

    setShowMainLoader(true);
    const formData = new FormData();
    let subscriptionCopy = {...subscription};
    subscriptionCopy.curated_products = curatedProductsData.map((product) => {
      return product.clsvenstyclr;
    });
    formData.append('data', JSON.stringify(subscriptionCopy));
    api.post(`/api/subscriptions/save`, formData, (err, res) => {
      if (!err) {
        if(!subscription.id) {
         window.location.href = '/a/subscriptions/'+ res.id;
        }
        showMessage('Success', 'Subscription saved', 'success');
      } else {
        let errMsg = 'Subscription was not saved.';
        errMsg += err.hasOwnProperty('message') ? ' ' + err.message : '';
        showMessage('Error', errMsg, 'error', 25000);
      }
      setShowMainLoader(false);
    });
  }, [subscription, curatedProductsData]);

  const mainLoader = showMainLoader ? (<span className="custom-loader">
        <Spinner size="large" color="inkLightest" />
      </span>) : null;

  const subscriptionProductUrl = `https://${subscription.domain}/admin/products/${subscription.shopify_product_id}` ;

  return (
    <React.Fragment>
      <div className="subscription-header">
        <div className="back-to-link">
          <a href="/a/subscriptions"><i className="fa fa-angle-double-left"/> Back to all subscriptions</a>
        </div>
        <div className="collection-builder__actions">
          <div>
            <a target="_blank" href={subscriptionProductUrl}>
              <div style={{display: 'flex', alignItems: 'center', cursor:'pointer'}}>
                <Icon source={ViewMajorMonotone} /> View
              </div>
            </a>
          </div>
          <ButtonGroup>
            <Button onClick={saveSubscription}>Save</Button>
          </ButtonGroup>
        </div>
      </div>
      <div className="collection-wrapper subscription-wrapper">
        {mainLoader}
        <div className="collection-preview-wrapper">
          <Card>
            <div className="subscription-details">
              <div className="subscription-details-title">
                <TextStyle variation="strong">Subscription Program Details</TextStyle>
              </div>
              <TextStyle variation="strong">Subscription Title:</TextStyle>
              <div className="subscription-field">
                <TextField
                  id="title"
                  type="text"
                  value={subscription.title}
                  label=""
                  onChange={(value) => onChange(value, 'title')}
                />
              </div>
              <TextStyle variation="strong">Product Title:</TextStyle>
              <div className="subscription-field">
                <TextField
                  id="product_title"
                  type="text"
                  value={subscription.product_title}
                  label=""
                  onChange={(value) => onChange(value, 'product_title')}
                />
                <span>* The name of the product as it should appear to the customer</span>
              </div>
              <Description
                title='Description'
                description={subscription.description}
                onDescriptionChange={onDescriptionChange}
              />
            </div>
          </Card>
          <Card>
            <div className="subscription-images-wrapper">
              <UploadFile
                files={files}
                setFiles={setFiles}
                uploadMessage={uploadMessage}
                bannerType={bannerType}
                handleUploadMessage={handleUploadMessage}
                loader={loading}
                forImages={true}
              />
              <div className="subscription-images">
                {subscriptionImages}
              </div>
            </div>
          </Card>
        </div>
        <div className="collection-builder-wrapper">
          <SubscriptionBuilder
            api={api}
            stores={stores}
            subscription={subscription}
            onChange={onChange}
            onChangeBoolean={onChangeBoolean}
            onSubscriptionStoreChange={(value) => onChange(value, 'store_id')}
          />
        </div>
      </div>
      <div style={{marginTop: '20px'}}>
        <Card>
          <div className="subscription-products">
            {
              subscription.program_type === 'curated_products' &&
              <CuratedProducts
                storeId={+subscription.store_id}
                api={api}
                products={curatedProductsData}
                setCuratedProducts={setCuratedProductsData}
                onChange={onChange}
              />
            }
            {
              subscription.program_type === 'system_selection' &&
              <SystemSelection
                storeId={+subscription.store_id}
                api={api}
                collectionId={subscription.collection_id}
                collectionTitle={subscription.collection_title}
                selectionMethod={subscription.selection_method}
                onChange={onChange}
              />
            }
          </div>
        </Card>
        <div className="subscription-bottom-save">
          <ButtonGroup>
            <Button onClick={saveSubscription}>Save</Button>
          </ButtonGroup>
        </div>
      </div>
    </React.Fragment>
  );
}

Subscription.propTypes = {
  api: PropTypes.object.isRequired
};

export default withRouter(Subscription);
