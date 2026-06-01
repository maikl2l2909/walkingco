import React, {useState, useCallback, useEffect} from 'react';
import PropTypes from 'prop-types';
import {withRouter} from "react-router-dom";
import CollectionBuilder from "./components/CollectionBuilder";
import ProductList from "./components/ProductsList";
import Heading from './components/Heading';
import {showMessage, getCollectionType} from '../../utils';
import {COLLECTION_SORT_TYPES, COLLECTION_TYPES} from "../../constants";
import {Button, ButtonGroup} from "@shopify/polaris";

function Collection({api, match}) {
  const [collection, setCollection] = useState({
    id: null,
    store_id: null,
    title: '',
    handle: '',
    type: 'auto',
    conditionType: 'conditions',
    file: null,
    conditions: ' ',
    automatedConditions: [{field: 'product_name', condition: '=', value: ''}],
    sort_order: 'title_asc',
    downWeightFactor: 1,
  });
  const [loading, setLoading] = useState(false);
  const [page, setPage] = useState(1);
  const [collectionProducts, setCollectionProducts] = useState([]);
  const [isProductsOrderChanged, setChangedOrder] = useState(false);
  const [stores, setStores] = useState([]);
  const [productsOnPage, setProductsOnPage] = useState(48);

  const setCollectionCondition = useCallback((value) => {
    setCollection(prevState => ({...prevState, ['automatedConditions']: value}));
  }, [collection]);

  const handleCollectionChange = useCallback((value, id, event) => {
    if (event.target.type === 'radio') {
      if (id === 'auto') {
        setCollection(prevState => ({...prevState, [event.target.name]: id, conditionType: 'conditions'}));
      }

      setCollection(prevState => ({...prevState, [event.target.name]: id}));
      return;
    }
    setCollection(prevState => ({...prevState, [id]: value}));
  }, [collection]);

  const handleDropZoneDrop = useCallback(
    (_dropFiles, acceptedFiles, _rejectedFiles) =>
      setCollection((prevState, file)=> ({...prevState, file: acceptedFiles[0]})),
    [],
  );

  const handleCollectionStore = useCallback((value) => {
    setCollection(prevState => ({...prevState, store_id: value}))
  }, []);

  const onDescriptionChange = useCallback((data) => {
    setCollection(prevState => ({ ...prevState, description: data }));
  }, [collection.description]);

  const fetchStores = () => {
    api.get('/api/stores/all', (err, res) => {
      if (!err) {
        setStores(res);
      } else {
        showMessage('Error', 'Enabled stores not found', 'error', 20000);
      }
    })
  };

  const searchCollectionProducts = () => {
    fetchCollectionProducts();
  };

  const applyOrder = () => {
    const formData = new FormData();
    const data = {
      id: collection.id,
      type: getCollectionType(collection.type, collection.conditionType),
      storeProductsIds: collectionProducts.map(product => product.id),
    };
    formData.append('data', JSON.stringify(data));

    api.post('/api/store-collections/products-resort', formData, (err, res) => {
      setChangedOrder(false);
      if (err) {
        let errMsg = 'Collection products order was not saved.';
        errMsg += err.hasOwnProperty('message') ? ' ' + err.message : '';
        showMessage('Error', errMsg, 'error');
      } else {
        showMessage('Success', 'Collection products order saved', 'success');
      }
    });
  };

  const mapCollectionType = (type) => {
    if (type === COLLECTION_TYPES.manual) {
      return {
        type: 'manually',
        conditionType: '',
      };
    }

    if (type === COLLECTION_TYPES.automatedCsv) {
      return {
        type: 'auto',
        conditionType: 'csv',
      };
    }

    if (type === COLLECTION_TYPES.automatedSql) {
      return {
        type: 'auto',
        conditionType: 'sql',
      };
    }

    return {
      type: 'auto',
      conditionType: 'conditions',
    };
  };

  const getCollectionCondition = (query) => {
    try {
      let automatedConditions = JSON.parse(query);
      return {
        conditions: '',
        automatedConditions,
      };
    } catch (e) {
      return {
        conditions: query,
        automatedConditions: [{field: 'product_name', condition: '=', value: ''}]
      }
    }
  };

  const fetchCollection = (id) => {
    api.get(`/api/store-collections/${id}`, (err, res) => {
      if (!err) {
        let type = mapCollectionType(res.type);
        let conditions = getCollectionCondition(res.query);
        let collection = {
          id: res.id,
          store_id: res.store_id,
          title: res.title,
          handle: res.handle,
          description: res.description,
          type: type.type,
          conditionType: type.conditionType,
          conditions: conditions.conditions,
          automatedConditions: conditions.automatedConditions,
          sort_order: res.sort_order,
          downWeightFactor: res.downweight_factor || 1,
        };

        setCollection(prevState => {
          return Object.assign({}, prevState, collection);
        });
      } else {
        showMessage('Error', 'Collection was not found', 'error');
      }
    });
  };

  const fetchCollectionProducts = () => {
    const type = getCollectionType(collection.type, collection.conditionType);
    const formData = new FormData();
    const data = {
      id: collection.id,
      store_id: collection.store_id,
      sort_order: collection.sort_order,
      type:  type,
      query: type === COLLECTION_TYPES.automated ? collection.automatedConditions : collection.conditions,
      page: page,
      limit: productsOnPage,
    };

    if (collection.file) {
      formData.append('clsvenstyclrs', collection.file);
    }

    if (!data.store_id) {
      return;
    }

    if (!data.id && COLLECTION_TYPES.manual === collection.type) {
      return;
    }

    if (COLLECTION_SORT_TYPES.bestSellers === collection.sort_order || COLLECTION_SORT_TYPES.grossMargin === collection.sort_order) {
      data.downweight_factor = collection.downWeightFactor;
    }

    setLoading(true);
    formData.append('data', JSON.stringify(data));
    api.post('/api/store-products/search', formData, (err, res) => {
      setLoading(false);
      if (!err) {
        setCollectionProducts(res);
      } else {
        showMessage('Error', err.message, 'error', 25000);
      }
    });
  };

  useEffect(() => {
    fetchCollectionProducts();
  }, [page, productsOnPage]);

  useEffect(() => {
    if (match.params.id) {
      fetchCollection(match.params.id);
    }
    fetchStores();
  }, []);

  useEffect(() => {
    fetchCollectionProducts();
  }, [collection.id]);

  const handlePageChange = useCallback((value) => {
    if (value === 'next') {
      setPage(prevState => prevState + 1);
    }
    if (value === 'prev') {
      setPage(prevState => {
         if (prevState > 1) {
           return prevState - 1;
         }
      });
    }
  }, []);

  const saveCollection = () => {
    const type = getCollectionType(collection.type, collection.conditionType);
    const formData = new FormData();
    const data = {
      title: collection.title || '',
      description: collection.description || '',
      handle: collection.handle || '',
      store_id: collection.store_id,
      sort_order: collection.sort_order,
      type:  type,
      downweight_factor: collection.downWeightFactor,
      query: type === COLLECTION_TYPES.automated ? JSON.stringify(collection.automatedConditions) : collection.conditions,
    };

    if (collection.file) {
      formData.append('clsvenstyclrs', collection.file);
    }

    if (collection.id) {
      data.id = collection.id;
      if (isProductsOrderChanged) {
        data.storeProductsIds = collectionProducts.map(product => product.id);
      }
      formData.append('data', JSON.stringify(data));
      api.post(`/api/store-collections/${collection.id}/update`, formData, (err, res) => {
        setChangedOrder(false);
        if (!err) {
          showMessage('Success', 'Collection saved', 'success');
        } else {
          let errMsg = 'Collection products order was not saved.';
          errMsg += err.hasOwnProperty('message') ? ' ' + err.message : '';
          showMessage('Error', errMsg, 'error', 25000);
        }
      });
    } else {
      formData.append('data', JSON.stringify(data));
      api.post('/api/store-collections', formData, (err, res) => {
        if (!err) {
          setCollection(prevState => ({
            ...prevState,
            id: res.id,
          }));
          showMessage('Success', 'Collection saved', 'success');
        } else {
          let errMsg = 'Collection products order was not saved.';
          errMsg += err.hasOwnProperty('message') ? ' ' + err.message : '';
          showMessage('Error',  errMsg,'error', 25000);
        }
      });
    }
  };

  const syncCollection = () => {
    api.post(`/api/store-collections/${collection.id}/sync`, {}, (err, res) => {
      if (err) {
        showMessage('Error', err.error, 'error', 10000);
      } else {
        showMessage('Success', 'Sync process is running in a background', 'success');
      }
    });
  };

  const url = () => {
    if (collection.store_id) {
      const store = stores.filter(store => store.id === collection.store_id);

      if (store.length) {
        const handle = collection.handle.indexOf('/') === 0 ? collection.handle : '/' + collection.handle;
        return `https://${store[0].domain}/collections${handle}`;
      }
    }

    return '#';
  };

  const setOrder = (value) => {
    setCollectionProducts(value);
    setChangedOrder(true);
  };

  return (
    <React.Fragment>
      <Heading
        title={collection.title}
        url={url()}
        isCollectionExist={!!collection.id}
        onSync={syncCollection}
        onSave={saveCollection}
      />
      <div className="collection-wrapper">
        <div className="collection-preview-wrapper">
          <ProductList
            page={page}
            sortOrder={collection.sort_order}
            productsOnPage={productsOnPage}
            handleProductsOnPageChange = {value => setProductsOnPage(parseInt(value))}
            handlePageChange={handlePageChange}
            products={collectionProducts}
            setOrder={setOrder}
            loading={loading}
            applyOrder={applyOrder}
            search={searchCollectionProducts}
          />
        </div>
        <div className="collection-builder-wrapper">
          <CollectionBuilder
            api={api}
            stores={stores}
            collection={collection}
            applyFilter={searchCollectionProducts}
            setCollectionCondition={setCollectionCondition}
            onCollectionChange={handleCollectionChange}
            onDescriptionChange={onDescriptionChange}
            onFileUpload={handleDropZoneDrop}
            onCollectionStoreChange={handleCollectionStore}
          />
          <div className="collection-builder__actions">
            <ButtonGroup>
              {!!collection.id ? (<Button onClick={syncCollection}>Sync with Shopify</Button>) : null}
              <Button onClick={saveCollection}>Save</Button>
            </ButtonGroup>
          </div>
        </div>
      </div>
    </React.Fragment>
  );
}

Collection.propTypes = {
  api: PropTypes.object.isRequired,
};

export default withRouter(Collection);
