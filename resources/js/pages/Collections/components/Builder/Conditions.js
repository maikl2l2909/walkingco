import React, {useState, useCallback, useEffect} from 'react';
import PropTypes from 'prop-types';
import {
  Banner,
  Button, List,
  RadioButton, Spinner,
  Stack,
  TextStyle,
} from "@shopify/polaris";
import useDebounce from "../../../../helpers/use-debounce";
import ResourcePicker from "./ResourcePicker";
import SqlBuilder from "./SqlBuilder";
import AutomatedBuilder from "./AutomatedBuilder";
import {COLLECTION_SORT_TYPES, COLLECTION_TYPES} from "../../../../constants";
import {getCollectionType} from "../../../../utils";
import CsvBuilder from "./CsvBuilder";

const Conditions = ({
                      api,
                      collection,
                      onConditionChange,
                      onFileUpload,
                      setCollectionCondition,
                      applyFilter
                    }) => {
  const [storeProducts, setStoreProducts] = useState([]);
  const [page, setPage] = useState(1);
  const [selectedItems, setSelectedItems] = useState([]);
  const [queryValue, setQueryValue] = useState(null);
  const debouncedQueryParam = useDebounce(queryValue, 600);
  const productsLimit = 25;
  const [loading, setLoading] = useState(true);

  const handleQueryValueChange = useCallback(
    (value) => setQueryValue(value),
    [],
  );
  const handleQueryValueRemove = useCallback(() => setQueryValue(null), []);
  const fetchStoreProducts = () => {
    setLoading(true);
    const q = debouncedQueryParam ? debouncedQueryParam : '';
    api.get(`/api/store-products?store_id=${collection.store_id}&q=${q}&page=${page}&limit=${productsLimit}&optional_collection_id=${collection.id}`,
      (err, res) => {
        setLoading(false);
        if (!err) {
          setStoreProducts(res);
        }
      });
  };

  const addProductsToCollection = (ids = []) => {
    const data = {
      ids: ids.length ? ids : selectedItems,
    };

    api.post(`/api/store-collections/${collection.id}/add`, data, (err, res) => {
      if (!err) {
        fetchStoreProducts();
      }
    });
  };

  const removeProductsFromCollection = (ids = []) => {
    const data = {
      ids: ids.length ? ids : selectedItems,
    };

    api.post(`/api/store-collections/${collection.id}/remove`, data, (err, res) => {
      if (!err) {
        fetchStoreProducts();
      }
    });
  };

  useEffect(() => {
    if (collection.type === 'manually' && collection.id)
      fetchStoreProducts(debouncedQueryParam);
  }, [debouncedQueryParam, page, collection.type]);

  const onPageChange = useCallback((value) => {
    if (value === 'next') {
      setPage(prevPage => prevPage + 1);
    }

    if (value === 'prev') {
      setPage(prevPage => {
        if (prevPage > 1) {
          return prevPage - 1;
        }
      });
    }
  }, [page]);

  const getAutomatedBuilder = () => {
    if (collection.type === 'auto' && collection.conditionType === 'sql') {
      return (
        <SqlBuilder
          storeId={+collection.store_id}
          conditions={collection.conditions}
          onConditionChange={onConditionChange}
          applyFilter={applyFilter}
        />
      );
    } else if (collection.type === 'auto' && collection.conditionType === 'csv') {
      return (
        <CsvBuilder
          file={collection.file}
          onFileUpload={onFileUpload}
          applyFilter={applyFilter}
        />
      )
    }

    return (
      <AutomatedBuilder
        api={api}
        storeId={+collection.store_id}
        automatedConditions={collection.automatedConditions}
        setCondition={setCollectionCondition}
      />
    );
  };

  const autoBuilder = (
    <React.Fragment>
      <TextStyle variation="strong">Conditions:</TextStyle>
      <Stack>
        <span className="text-regular">Products must match:</span>
        <RadioButton
          label="use conditions"
          id="conditions"
          name="conditionType"
          checked={collection.conditionType === 'conditions'}
          onChange={(value, id) => onConditionChange(value, id, event)}
        />
        <RadioButton
          label="use sql query"
          id="sql"
          name="conditionType"
          checked={collection.conditionType === 'sql'}
          onChange={(value, id) => onConditionChange(value, id, event)}
        />
        <RadioButton
          label="use csv file"
          id="csv"
          name="conditionType"
          checked={collection.conditionType === 'csv'}
          onChange={(value, id) => onConditionChange(value, id, event)}
        />
      </Stack>
      {getAutomatedBuilder()}
    </React.Fragment>
  );

  const getBuilder = () => {
    if (collection.type === 'manually') {
      if (collection.id) {
        return (
          <ResourcePicker
            page={page}
            products={storeProducts}
            query={queryValue}
            loading={loading}
            selectedItems={selectedItems}
            productsLimit={productsLimit}
            onSelectionChange={setSelectedItems}
            handleQueryChange={handleQueryValueChange}
            handleQueryRemove={handleQueryValueRemove}
            addProductsToCollection={addProductsToCollection}
            removeProductsFromCollection={removeProductsFromCollection}
            onPageChange={onPageChange}
          />
        );
      }

      return <Banner
        title="Manual product selection is't available yet"
        status="warning"
      >
        <List>
          <List.Item>
            Please save the manual collection to activate it.
          </List.Item>
        </List>
      </Banner>
    }

    return autoBuilder;
  };

  return (
    <div className="conditions-builder">
      {getBuilder()}
      { getCollectionType(collection.type, collection.conditionType) === COLLECTION_TYPES.automated
        && collection.conditionType === 'conditions' ? (
        <div className="conditions-apply-rules">
          <Button onClick={applyFilter} children="Apply Rules"/>
        </div>
      ) : null}
    </div>
  );
};

Conditions.propTypes = {
  collection: {
    conditionType: 'conditions',
  },
};

Conditions.propTypes = {
  api: PropTypes.object,
  collection: PropTypes.object.isRequired,
  onConditionChange: PropTypes.func.isRequired,
  applyFilter: PropTypes.func.isRequired,
  onFileUpload: PropTypes.func.isRequired,
};

export default Conditions;