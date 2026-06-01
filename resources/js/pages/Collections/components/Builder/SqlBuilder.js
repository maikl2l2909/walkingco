import {Button, TextContainer, TextField} from "@shopify/polaris";
import React from "react";
import * as PropTypes from "prop-types";

const SqlBuilder = ({
                      storeId,
                      conditions,
                      onConditionChange,
                      applyFilter,
                    }) => {
  return (
    <React.Fragment>
      <TextContainer>
        <p>SELECT DISTINCT sp.id FROM store_products sp</p>
        <p>INNER JOIN master_products mp ON mp.id = sp.product_id AND sp.store_id={storeId} AND sp.deleted=0 and sp.quantity>0</p>
        <p>LEFT JOIN products p ON mp.company_id=p.company_id AND mp.clsvenstyclr = p.clsvenstyclr and p.current_price>0</p>
        <p>LEFT JOIN product_shopify_collection psc ON sp.id = psc.store_product_id</p>
        <p>...</p>
      </TextContainer>
      <TextField
        type="text"
        value={conditions}
        id="conditions"
        name="conditions"
        label=""
        multiline={8}
        onChange={(value, id) => onConditionChange(value, id, event)}
      />
      <TextContainer>
        <p>ORDER BY ...;</p>
      </TextContainer>
      <hr />
      <Button onClick={applyFilter}>Run Query</Button>
    </React.Fragment>
  );
};

SqlBuilder.propTypes = {
  storeId: PropTypes.number.isRequired,
  conditions: PropTypes.string.isRequired,
  onConditionChange: PropTypes.func.isRequired,
  applyFilter: PropTypes.func.isRequired,
};

export default SqlBuilder;