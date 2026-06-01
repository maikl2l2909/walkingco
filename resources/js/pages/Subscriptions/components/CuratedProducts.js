import React, {useCallback, useState, useEffect, useMemo} from 'react';
import {Autocomplete, Icon, Spinner, TextField, TextStyle} from '@shopify/polaris';
import {SearchMinor} from '@shopify/polaris-icons';
import {showMessage} from "../../../utils";
import {GridContextProvider, GridDropZone, GridItem, swap} from "react-grid-dnd";
import Product from "../../Collections/components/Product";

const CuratedProducts = ({api, storeId, products, setCuratedProducts}) => {

  const [selectedOptions, setSelectedOptions] = useState([]);
  const [inputValue, setInputValue] = useState('');
  const [options, setOptions] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    let data = [];
    products.forEach((product) => {
      if(!product.product_id) {
        data.push(product.clsvenstyclr);
      }
    });

    if(data.length > 0) {
      setLoading(true);
      api.post('/api/subscriptions/get-curated-products-data', {clsvenstyclrs: data}, (err, res) => {
        if (!err) {
          let productsCopy = products.map((product) => {
            for(let i = 0; i < res.length; i++) {
              if(product.clsvenstyclr === res[i].clsvenstyclr) {
                product.name = res[i].name;
                product.product_id = res[i].product_id;
                product.image = res[i].image;
                product.data.originalPrice = res[i].originalPrice;
                product.data.currentPrice = res[i].currentPrice;
                break;
              }
            }
            return product;
          });

          setCuratedProducts(productsCopy);
        } else {
          if(err.hasOwnProperty('message')) {
            showMessage('Error',  err.message,'error', 25000);
          }
        }
        setLoading(false);
      });
    }
  }, [products]);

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
          api.get('/api/subscriptions/search-products?value=' + value + '&storeId=' + storeId, (err, res) => {
            if (!err) {
              const resultOptions = res.map((product) => {
                return {value: product.clsvenstyclr, label: product.name}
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
      let productsCopy = [...products];
      productsCopy.push({
        product_id: null,
        name: selectedText[selectedText.length - 1],
        clsvenstyclr: selected[selected.length - 1],
        image: '',
        data: {
          originalPrice: 0,
          currentPrice: 0
        }
      });
      setCuratedProducts(productsCopy);
      setLoading(false);
    },
    [options, products],
  );

  function onDrop(sourceId, sourceIndex, targetIndex) {
    const nextState = swap(products, sourceIndex, targetIndex);
    setCuratedProducts(nextState);
  }

  const removeProduct = (id) => {
    const newProducts = products.filter((product) => {
      return +product.product_id !== +id;
    });
    setCuratedProducts(newProducts);
  };

  const boxesPerRow = useMemo(() => {
      let boxes = 2;
      if(window.innerWidth > 968) {boxes = 3;}
      if(window.innerWidth > 1250) {boxes = 4;}

      return boxes;
    }, [window.innerWidth]);

  const rowHeight = useMemo(() => {
    let height = 250;
    if(window.innerWidth > 968) {height = 260;}
    if(window.innerWidth > 1250) {height = 270;}
    if(window.innerWidth > 1450) {height = 320;}
    if(window.innerWidth > 1450) {height = 360;}

    return height;
  }, [window.innerWidth]);

  const productsListDropable = (<GridContextProvider onChange={onDrop}>
      <GridDropZone
        id="products"
        boxesPerRow={boxesPerRow}
        rowHeight={rowHeight}
        style={{height: Math.ceil(products.length / boxesPerRow) * rowHeight + 'px'}}
      >

        {products.map((product) => {
          return (
            <GridItem key={product.clsvenstyclr}>
              <div className="product-wrapper">
                <span className="remove-product" onClick={() => removeProduct(product.product_id)}>✖</span>
                <Product product={product}/>
              </div>
            </GridItem>
          );
        })}
      </GridDropZone>
  </GridContextProvider>);

  const textField = (
    <Autocomplete.TextField
      onChange={updateText}
      value={inputValue}
      prefix={<Icon source={SearchMinor} color="base" />}
      placeholder="Search Products"
    />
  );

  const productLoader = loading ? <span className="product-loader"><Spinner size="large" color="inkLightest" /></span> : null;

  return (
    <>
      <div className="subscription-details-title">
        <TextStyle variation="strong">Program Details - Curated Products</TextStyle>
      </div>
      <p style={{margin: '5px 0 20px 0'}}>Note: when this program runs it will send one of each products listed to the customer...</p>
      <Autocomplete
        options={options}
        selected={selectedOptions}
        onSelect={updateSelection}
        textField={textField}
      />
      <div className="product-list">
        <div className="collection-products-list-dropable">
          {productLoader}
          {productsListDropable}
        </div>
      </div>
    </>
  );
};

export default CuratedProducts;
