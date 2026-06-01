import React, {useEffect, useState} from 'react';
import {Select, TextStyle} from "@shopify/polaris";
import * as PropTypes from "prop-types";
import {showMessage} from "../../../../utils";

const StoresList = ({api, stores, disabled, storeId, onStoreChange}) => {
  const [defaultStore, setDefaultStore] = useState('');

  const getStoreOptions = () => {
    let options = [{label: 'Select store', value: ''}];
    for (const store of stores) {
      options.push({
        label: store.name,
        value: `${store.id}`
      });
    }

    return options;
  };

  useEffect(() => {
    if (storeId === 0 && stores.length > 0) {
      setDefaultStore(`${stores[0].id}`);
      onStoreChange(stores[0].id);
    } else {
      setDefaultStore(storeId);
    }
  }, [stores, storeId]);

  return (
    <div className="collection-stores-list">
      <Select
        id="store_id"
        name="store_id"
        disabled={disabled}
        options={getStoreOptions()}
        onChange={(value) => onStoreChange(value)}
        value={`${defaultStore}`}
        label={<TextStyle variation="strong">Store:</TextStyle>}/>
    </div>
  );
};

StoresList.propTypes = {
  api: PropTypes.object.isRequired,
  stores: PropTypes.array.isRequired,
  disabled: PropTypes.bool.isRequired,
  storeId: PropTypes.number,
  onStoreChange: PropTypes.func.isRequired,
};

export default StoresList;