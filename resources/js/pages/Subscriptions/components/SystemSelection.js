import React, {useCallback, useState, useEffect, useMemo} from 'react';
import {Autocomplete, Icon, Pagination, Select, Spinner, TextStyle} from '@shopify/polaris';
import {SearchMinor} from '@shopify/polaris-icons';
import {showMessage} from "../../../utils";
import Product from "../../Collections/components/Product";

const SystemSelection = ({api, storeId, collectionId, collectionTitle, selectionMethod, onChange}) => {

  const [selectedOptions, setSelectedOptions] = useState([]);
  const [inputValue, setInputValue] = useState('');
  const [options, setOptions] = useState([]);
  const [loading, setLoading] = useState(false);
  const [products, setProducts] = useState([]);
  const [page, setPage] = useState(1);
  const productsOnPage = 24;

  useEffect(() => {
    if(collectionId && selectionMethod !== '') {
      setLoading(true);

      api.post('/api/subscriptions/get-selection-products', {collectionId, selectionMethod, page, productsOnPage}, (err, res) => {
        if (!err) {
          setProducts(res);
        } else {
          if(err.hasOwnProperty('message')) {
            showMessage('Error',  err.message,'error', 25000);
          }
        }
        setLoading(false);
      });
    }
  }, [collectionId, selectionMethod, page]);

  const updateText = useCallback(
    (value) => {
      setInputValue(value);

      if (!loading) {
        setLoading(true);
      }

      setTimeout(() => {
        if (value === '') {
          setOptions([]);
          setLoading(false);
          return;
        }

        if(value.length > 3) {
          api.get('/api/subscriptions/search-collections?value=' + value + '&storeId=' + storeId, (err, res) => {
            if (!err) {
              const resultOptions = res.map((collection) => {
                return {value: collection.id + '', label: collection.name}
              });
              setOptions(resultOptions);
              setLoading(false);
            }
          })
        }
      }, 300);
    },
    [options, loading],
  );

  const updateSelection = useCallback(
    (selected) => {
      setLoading(true);
      const selectedText = selected.map((selectedItem) => {
        const matchedOption = options.find((option) => {
          return option.value.match(selectedItem);
        });
        return matchedOption && matchedOption.label;
      });

      setSelectedOptions(selected);
      setInputValue(selectedText);
      onChange(selectedText[selectedText.length - 1], 'collection_title');
      onChange(selected[selected.length - 1], 'collection_id');
      setLoading(false);
    },
    [options, products],
  );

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

  const productsList = products.map((product) => {
    return  <Product key={product.product_id} product={product}/>;
  });

  const textField = (
    <Autocomplete.TextField
      onChange={updateText}
      value={inputValue}
      prefix={<Icon source={SearchMinor} color="base" />}
      placeholder="Search Collections"
    />
  );

  const selectionMethodOptions = [
    {label: 'Lowest Price', value: 'lowest_price'},
    {label: 'Highest Price', value: 'highest_price'},
    {label: 'Highest Quantity', value: 'highest_quantity'},
    {label: 'Random Selection', value: 'random'}
  ];

  const getSelectionName = useMemo(() => {
    let title = '';
    selectionMethodOptions.forEach((method) => {
      if(selectionMethod === method.value && selectionMethod !== '') {
        title = method.label;
      }
    });
    return title;
  }, [selectionMethod]);

  const productLoader = loading ? <span className="product-loader"><Spinner size="large" color="inkLightest" /></span> : null;

  return (
    <>
      <div className="subscription-details-title">
        <TextStyle variation="strong">Program Details - {getSelectionName} Product Selection</TextStyle>
      </div>
      <p style={{margin: '5px 0 20px 0'}}>
        Note: when this program runs it will select 1 product from the assigned collection using the selection method and matching the users designated size:
      </p>
      <ul>
        <li>Lower Price - will send the lowest price item first</li>
        <li>Highest Price - will send the highest priced items first</li>
        <li>Highest Quantity - the units with the most quantity will be sent</li>
        <li>Random - a product will be selected randomly from the collections</li>
      </ul>
      <h4>Collection Title: { collectionTitle }</h4>
      <div className="system-selection-wrapper">
        <Autocomplete
          options={options}
          selected={selectedOptions}
          onSelect={updateSelection}
          textField={textField}
        />
        <div className="subscription-field-value">
          <Select
            options={selectionMethodOptions}
            onChange={(value) => onChange(value, 'selection_method')}
            value={selectionMethod}
           label=""
          />
        </div>
      </div>
      <div className="product-list">
        <div className="collection-products">
          <div className="collection-products-list">
            {productLoader}
            {productsList}
          </div>
          {products.length > 0 &&
            <div className="pagination-wrapper">
              <Pagination
                hasPrevious={page > 1}
                onPrevious={() => {
                  handlePageChange('prev')
                }}
                hasNext={products.length === productsOnPage}
                onNext={() => {
                  handlePageChange('next')
                }}
              />
            </div>
          }
        </div>
      </div>
    </>
  );
};

export default SystemSelection;
